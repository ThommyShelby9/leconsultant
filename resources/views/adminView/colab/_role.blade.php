{{-- Choix du rôle d'un collaborateur, avec ses permissions affichées ; super administrateur réservé au super administrateur. --}}
@php($actuel = old('admin_role_id', $admin->admin_role_id ?? null))
@php($moi = auth('admin')->user())
<div class="field"><label for="admin_role_id">Rôle</label>
    <select class="input" id="admin_role_id" name="admin_role_id" onchange="document.querySelectorAll('[data-role-perms]').forEach(e => e.hidden = e.dataset.rolePerms !== this.value)">
        <option value="">— Choisir —</option>
        @foreach ($roles as $r)<option value="{{ $r->id }}" @selected((string) $actuel === (string) $r->id)>{{ $r->nom }} ({{ count($r->permissions ?? []) }} permission(s))</option>@endforeach
    </select>
    @foreach ($roles as $r)
        <div class="hint" data-role-perms="{{ $r->id }}" @if ((string) $actuel !== (string) $r->id) hidden @endif>
            Ce rôle donne accès à : @forelse ($r->permissions ?? [] as $p)<strong>{{ \App\Support\AdminPermissions::LISTE[$p][1] ?? $p }}</strong>@if (!$loop->last), @endif @empty aucune page. @endforelse
        </div>
    @endforeach
    @if ($moi->is_super)<div class="hint"><a href="{{ route('admin.roles.index') }}">Gérer les rôles et voir qui a accès à quoi</a></div>@endif
</div>
@if ($moi->is_super)
    <label class="field" style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="is_super" value="1" @checked(old('is_super', $admin->is_super ?? false))>
        Super administrateur : tous les droits, y compris la gestion des rôles (le rôle choisi est alors ignoré).</label>
@endif
