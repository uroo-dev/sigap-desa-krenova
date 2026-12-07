<x-profil-hero
    :user="$user ?? auth()->user()"
    :warga="$warga ?? null"
    role-label="Masyarakat Desa"
    :avatar-route="route('masyarakat.profil.avatar')"
    :edit-href="route('masyarakat.profil.index') . '#form-data-pribadi'"
    :navigate-edit="true"
/>
