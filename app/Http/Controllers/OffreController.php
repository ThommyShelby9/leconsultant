<?php

namespace App\Http\Controllers;

use App\Models\Autorite;
use App\Models\Localite;
use App\Models\Offre;
use App\Models\Type;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Administration des appels d'offres (refonte, novembre 2026).
 * Les alertes ne partent pas d'ici : la commande alertes:envoyer traite chaque offre une fois stable (2 minutes
 * sans modification), pour les seuls abonnés. Les dossiers PDF sont rangés hors du dossier public.
 */
class OffreController extends Controller
{
    /** Liste avec recherche (titre, référence) et filtre en cours / closes. */
    function storeOffre(Request $request)
    {
        $offres = DB::table('offres')
            ->join('autorites', 'offres.ac_id', '=', 'autorites.id')
            ->leftJoin('localites', 'localites.id', '=', 'offres.localite_id')
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w->where('offres.titre', 'like', "%{$v}%")->orWhere('offres.reference', 'like', "%{$v}%")))
            ->when($request->etat === 'cours', fn ($q) => $q->where('offres.dateExpiration', '>=', now()->toDateString()))
            ->when($request->etat === 'closes', fn ($q) => $q->where('offres.dateExpiration', '<', now()->toDateString()))
            ->orderByDesc('offres.id')
            ->select(['offres.*', 'autorites.name as autName', 'localites.nom as zone'])
            ->paginate(25)->withQueryString();
        return view('adminView.offre.liste', ['offres' => $offres]);
    }

    function publierOffre(Request $request)
    {
        $data = $this->formData(null);
        // Offre collectée automatiquement : formulaire prérempli, relu et complété par l'équipe avant publication.
        if ($request->proposee && ($p = DB::table('offres_proposees')->where('id', $request->proposee)->where('statut', 'en_attente')->first())) {
            $data['proposee'] = $p;
            $data['prefill'] = $this->prefill(json_decode($p->donnees, true) ?: [], $p, $data);
        }
        return view('adminView.offre.form', $data);
    }

    /** Correspondances entre les champs extraits et le formulaire (autorité et zone rapprochées par leur nom). */
    private function prefill(array $d, object $p, array $refs): array
    {
        $norm = fn ($s) => trim(mb_strtolower(\Illuminate\Support\Str::ascii((string) $s)));
        $aut = !empty($d['autorite_portail_id']) ? $refs['autorites']->firstWhere('portail_id', $d['autorite_portail_id']) : null;
        if (!$aut && !empty($d['autorite'])) {
            $n = $norm($d['autorite']);
            $aut = $refs['autorites']->first(fn ($a) => $norm($a->name) === $n)
                ?? $refs['autorites']->first(fn ($a) => mb_strlen($norm($a->name)) > 5 && (str_contains($n, $norm($a->name)) || str_contains($norm($a->name), $n)))
                ?? $refs['autorites']->first(fn ($a) => mb_strlen(trim((string) $a->abreviation)) >= 3 && $norm($a->abreviation) === $n); // sigle (ONIP, SBEE…)
        }
        $zone = !empty($d['zone']) ? $refs['zones']->first(fn ($z) => $norm($z->nom) === $norm($d['zone'])) : null;
        $zone ??= $aut?->localite_id ? $refs['zones']->firstWhere('id', $aut->localite_id) : null; // commune ou département de l'autorité
        return array_filter([
            'titre' => $d['titre'] ?? $p->titre, 'reference' => $d['reference'] ?? null, 'depot' => $d['lieu_depot'] ?? null,
            'autorite' => $aut?->id, 'zone' => $zone?->id, 'dateExp' => $d['date_limite'] ?? null, 'dateOuv' => $d['date_ouverture'] ?? ($d['date_limite'] ?? null),
            'heureOuv' => $d['heure_ouverture'] ?? null, 'heure_limite' => $d['heure_limite'] ?? null, 'nature' => $d['nature'] ?? null, 'procedure' => $d['procedure'] ?? null,
            'portee' => $d['portee'] ?? null, 'financement' => $d['financement'] ?? null, 'financement_type' => $d['financement_type'] ?? null,
            'montant_estime' => $d['montant_estime'] ?? null, 'caution' => $d['caution'] ?? null, 'prix_dossier' => $d['prix_dossier'] ?? null,
            'nb_lots' => $d['nb_lots'] ?? null, 'lots' => $d['lots'] ?? null, 'validite_offres' => $d['validite_offres'] ?? null,
            'lieu_consultation' => $d['lieu_consultation'] ?? null, 'reserve_mpme' => !empty($d['reserve_mpme']) ? 1 : null, 'source_url' => $p->url,
            'autorite_texte' => $d['autorite'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');
    }

    function editer($id)
    {
        $offre = Offre::findOrFail($id);
        return view('adminView.offre.form', $this->formData($offre));
    }

    public function saveOffre(Request $req)
    {
        $proposee = $req->proposee_id ? DB::table('offres_proposees')->where('id', $req->proposee_id)->where('statut', 'en_attente')->first() : null;
        $data = $this->validated($req, true, !$proposee); // offre collectée : dossier facultatif (PDF collecté ou lien de l'avis d'origine)
        // Contrôle des doublons avant publication : une offre semblable déjà en ligne demande une confirmation explicite.
        if (!$req->boolean('confirmer_doublon')) {
            $v = app(\App\Services\Collecte\Doublons::class)->verifier(['titre' => $data['titre'], 'reference' => $data['reference'], 'date_limite' => $data['dateExp'] ?? null,
                'autorite' => DB::table('autorites')->where('id', $data['autorite'])->value('name')], $proposee?->id);
            if ($v && $v['offre_id']) {
                return back()->withInput($req->except('fichier'))->with('doublon', $v + ['titre' => Offre::find($v['offre_id'])?->titre]);
            }
        }
        $offre = new Offre();
        $this->fill($offre, $data);
        $offre->datePublication = date('Y-m-d');
        $offre->writeBy = Auth::guard('admin')->id();
        if ($req->hasFile('fichier')) {
            $offre->fichier = $req->file('fichier')->store('offres', 'local');
        } elseif ($proposee && $proposee->fichier && Storage::disk('local')->exists($proposee->fichier)) {
            // PDF de l'avis collecté : rangé avec les dossiers des offres.
            $offre->fichier = 'offres/' . basename($proposee->fichier);
            Storage::disk('local')->move($proposee->fichier, $offre->fichier);
        } else {
            $offre->fichier = '';
        }
        $offre->save();
        $this->syncMarches($offre->id, $data['marche']);
        if ($proposee) {
            DB::table('offres_proposees')->where('id', $proposee->id)->update(['statut' => 'approuvee', 'offre_id' => $offre->id,
                'revue_par' => Auth::guard('admin')->id(), 'revue_le' => now(), 'updated_at' => now()]);
        }
        return redirect()->route('admin.offre.list')->with('msg-success', 'L\'offre est publiée. Les alertes partiront automatiquement dans quelques minutes.');
    }

    public function saveEdit(Request $req)
    {
        $data = $this->validated($req, false, false);
        $offre = Offre::findOrFail($data['id']);
        $this->fill($offre, $data);
        if ($req->hasFile('fichier')) {
            $this->deleteFile($offre->fichier);
            $offre->fichier = $req->file('fichier')->store('offres', 'local');
        }
        $offre->save();
        $this->syncMarches($offre->id, $data['marche']);
        return redirect()->route('admin.offre.list')->with('msg-success', 'L\'offre a été modifiée.');
    }

    function voir($id)
    {
        $offre = DB::table('offres')
            ->join('categories', 'offres.categ_id', 'categories.id')
            ->join('autorites', 'offres.ac_id', 'autorites.id')
            ->leftJoin('localites', 'localites.id', '=', 'offres.localite_id')
            ->leftJoin('types as src', 'src.id', '=', 'offres.source_id')
            ->leftJoin('types as dom', 'dom.id', '=', 'offres.domaine_activity')
            ->where('offres.id', $id)
            ->first(['offres.*', 'categories.title as categTitle', 'autorites.name as autName', 'localites.nom as zone', 'src.title as source', 'dom.title as domaine']);
        abort_unless($offre, 404);
        $marches = DB::table('offre_type')->join('types', 'types.id', '=', 'offre_type.type_id')->where('offre_id', $id)->pluck('types.title');
        $envois = DB::table('alerte_envois')->where('offre_id', $id)->count();
        return view('adminView.offre.voir', compact('offre', 'marches', 'envois'));
    }

    /** Dossier PDF d'une offre, pour l'équipe. */
    public function fichier($id)
    {
        $f = Offre::findOrFail($id)->fichier;
        $path = collect([storage_path('app/' . $f), storage_path('app/private/' . $f), public_path('upload_files/' . basename((string) $f))])->first(fn ($p) => $f && is_file($p));
        abort_unless($path, 404);
        return response()->file($path, ['Content-Type' => 'application/pdf']);
    }

    public function delete($id)
    {
        $offre = Offre::findOrFail($id);
        DB::transaction(function () use ($offre) {
            DB::table('offre_type')->where('offre_id', $offre->id)->delete();
            DB::table('alerte_envois')->where('offre_id', $offre->id)->delete();
            $offre->delete();
        });
        $this->deleteFile($offre->fichier);
        return redirect()->route('admin.offre.list')->with('msg-success', 'L\'offre a été supprimée.');
    }

    private function formData(?Offre $offre): array
    {
        return [
            'offre' => $offre,
            'autorites' => Autorite::orderBy('name')->get(['id', 'name', 'abreviation', 'categ_id', 'portail_id', 'localite_id']),
            'categories' => DB::table('categories')->orderBy('title')->pluck('title', 'id'),
            'domaines' => Type::where('useFor', 'activite')->orderBy('title')->get(),
            'marches' => Type::where('useFor', 'marche')->orderBy('title')->get(),
            'sources' => Type::where('useFor', 'source')->orderBy('id')->get(),
            'zones' => Localite::where('actif', true)->orderBy('ordre')->orderBy('nom')->get(),
            'marchesOffre' => $offre ? DB::table('offre_type')->where('offre_id', $offre->id)->pluck('type_id')->all() : [],
        ];
    }

    private function validated(Request $req, bool $creation, bool $dossierObligatoire): array
    {
        return $req->validate([
            'id' => [$creation ? 'nullable' : 'required', 'integer'],
            'reference' => ['required', 'string', 'max:60'],
            'titre' => ['required', 'string', 'max:255'],
            'depot' => ['required', 'string', 'max:255'],
            'autorite' => ['required', 'integer', 'exists:autorites,id'],
            'service' => ['nullable', 'string', 'max:255'],
            'marche' => ['required', 'array', 'min:1'], 'marche.*' => ['integer', 'exists:types,id'],
            'domaineActivite' => ['required', 'integer', 'exists:types,id'],
            'zone' => ['nullable', 'integer', 'exists:localites,id'],
            'source' => ['nullable', 'integer', 'exists:types,id'],
            'dateOuv' => ['required', 'date'],
            'heureOuv' => ['required', 'date_format:H:i'],
            'dateExp' => ['required', 'date', 'before_or_equal:dateOuv'],
            'fichier' => [$dossierObligatoire ? 'required' : 'nullable', 'file', 'mimes:pdf', 'max:10240'],
            // Mentions de l'avis (loi 2020-26, art. 29 et 48)
            'nature' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(\App\Support\MarchesPublics::NATURES))],
            'procedure' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(\App\Support\MarchesPublics::PROCEDURES))],
            'portee' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(\App\Support\MarchesPublics::PORTEES))],
            'financement_type' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(\App\Support\MarchesPublics::FINANCEMENTS))],
            'financement' => ['nullable', 'string', 'max:255'],
            'montant_estime' => ['nullable', 'integer', 'min:0'],
            'caution' => ['nullable', 'string', 'max:255'],
            'prix_dossier' => ['nullable', 'integer', 'min:0'],
            'nb_lots' => ['nullable', 'integer', 'min:1', 'max:500'],
            'lots' => ['nullable', 'string', 'max:5000'],
            'validite_offres' => ['nullable', 'integer', 'min:1', 'max:730'],
            'heure_limite' => ['nullable', 'date_format:H:i'],
            'lieu_consultation' => ['nullable', 'string', 'max:2000'],
            'reserve_mpme' => ['nullable', 'boolean'],
            'source_url' => ['nullable', 'url', 'max:500'],
        ], [
            'dateExp.before_or_equal' => 'La date de clôture doit précéder (ou égaler) la date d\'ouverture des plis.',
            'marche.required' => 'Choisissez au moins un type de marché.',
        ]);
    }

    private function fill(Offre $offre, array $d): void
    {
        $offre->titre = $d['titre'];
        $offre->reference = $d['reference'];
        $offre->lieu_depot = $d['depot'];
        $offre->dateExpiration = $d['dateExp'];
        $offre->dateOuverture = $d['dateOuv'];
        $offre->heureOuverture = $d['heureOuv'];
        $offre->ac_id = $d['autorite'];
        $offre->categ_id = Autorite::whereKey($d['autorite'])->value('categ_id'); // catégorie déduite de l'autorité
        $offre->service = $d['service'] ?? '';
        $offre->domaine_activity = $d['domaineActivite'];
        $offre->localite_id = $d['zone'] ?? null;
        $offre->source_id = $d['source'] ?? null;
        foreach (['nature', 'procedure', 'portee', 'financement_type', 'financement', 'montant_estime', 'caution', 'prix_dossier', 'nb_lots', 'lots',
                  'validite_offres', 'heure_limite', 'lieu_consultation', 'source_url'] as $f) {
            $offre->$f = ($d[$f] ?? '') === '' ? null : $d[$f];
        }
        $offre->reserve_mpme = (bool) ($d['reserve_mpme'] ?? false);
    }

    private function syncMarches(int $offreId, array $ids): void
    {
        DB::table('offre_type')->where('offre_id', $offreId)->delete();
        $now = now();
        DB::table('offre_type')->insert(array_map(fn ($t) => ['offre_id' => $offreId, 'type_id' => (int) $t, 'created_at' => $now, 'updated_at' => $now], array_unique($ids)));
    }

    private function deleteFile(?string $path): void
    {
        if (!$path) {
            return;
        }
        Storage::disk('local')->delete($path);
        $legacy = public_path('upload_files/' . basename($path));
        if (is_file($legacy)) {
            @unlink($legacy);
        }
    }
}
