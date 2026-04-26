<?php

namespace App\Policies;

use App\Models\Testimonial;
use App\Models\User;
use App\Policies\Concerns\AuthorizesViaTenantUser;

class TestimonialPolicy
{
    use AuthorizesViaTenantUser;

    public function viewAny(User $user): bool { return true; }
    public function view(User $user, Testimonial $testimonial): bool { return true; }

    public function create(User $user): bool { return $this->tenantUserCan($user, 'canCreate'); }
    public function update(User $user, Testimonial $testimonial): bool { return $this->tenantUserCan($user, 'canEdit'); }

    public function delete(User $user, Testimonial $testimonial): bool      { return $this->tenantUserCan($user, 'canDelete'); }
    public function restore(User $user, Testimonial $testimonial): bool     { return $this->tenantUserCan($user, 'canDelete'); }
    public function forceDelete(User $user, Testimonial $testimonial): bool { return $this->tenantUserCan($user, 'canDelete'); }

    public function publish(User $user, Testimonial $testimonial): bool { return $this->tenantUserCan($user, 'canPublish'); }
    public function archive(User $user, Testimonial $testimonial): bool { return $this->tenantUserCan($user, 'canPublish'); }
}
