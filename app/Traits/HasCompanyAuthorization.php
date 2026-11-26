<?php

namespace App\Traits;

use Illuminate\Auth\Access\AuthorizationException;

/**
 * Helper trait for company-level authorization checks
 */
trait HasCompanyAuthorization
{
    /**
     * Verify user belongs to company
     *
     * @throws AuthorizationException
     */
    protected function authorizeCompany($companyId)
    {
        if (auth()->user()->company_id !== (int) $companyId) {
            throw new AuthorizationException('Unauthorized access to this company.');
        }
    }

    /**
     * Verify user is company admin
     *
     * @throws AuthorizationException
     */
    protected function authorizeCompanyAdmin($companyId = null)
    {
        $companyId = $companyId ?? auth()->user()->company_id;

        if (auth()->user()->company_id !== (int) $companyId) {
            throw new AuthorizationException('Unauthorized access.');
        }

        if (! in_array(auth()->user()->role_in_company, ['owner', 'admin'])) {
            throw new AuthorizationException('Only admins can perform this action.');
        }
    }

    /**
     * Verify user is company owner
     *
     * @throws AuthorizationException
     */
    protected function authorizeCompanyOwner($companyId = null)
    {
        $companyId = $companyId ?? auth()->user()->company_id;

        if (auth()->user()->company_id !== (int) $companyId) {
            throw new AuthorizationException('Unauthorized access.');
        }

        if (auth()->user()->role_in_company !== 'owner') {
            throw new AuthorizationException('Only company owner can perform this action.');
        }
    }
}
