<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Trait HasCompany
 *
 * Automatically scopes all queries to current company
 * Add to all models that belong to a specific company
 *
 * Usage:
 *   class DynamicTable extends Model {
 *       use HasCompany;
 *   }
 */
trait HasCompany
{
    /**
     * Boot the trait - automatically scope queries by company_id
     */
    protected static function bootHasCompany()
    {
        // Add global scope to filter by company_id
        static::addGlobalScope('company', function (Builder $builder) {
            if (Auth::check() && Auth::user()->company_id) {
                $builder->where(
                    $builder->getModel()->getTable().'.company_id',
                    Auth::user()->company_id
                );
            }
        });

        // Automatically set company_id on create
        static::creating(function (Model $model) {
            if (Auth::check() && ! $model->company_id) {
                $model->company_id = Auth::user()->company_id;
            }
        });
    }

    /**
     * Query records without company filter (for admin/debugging)
     */
    public function scopeAllCompanies(Builder $query)
    {
        return $query->withoutGlobalScope('company');
    }

    /**
     * Query records for specific company
     */
    public function scopeForCompany(Builder $query, $companyId)
    {
        return $query->withoutGlobalScope('company')->where(
            $query->getModel()->getTable().'.company_id',
            $companyId
        );
    }

    /**
     * Scope to ensure model belongs to authenticated user's company
     */
    public function scopeOfCurrentCompany(Builder $query)
    {
        if (! Auth::check()) {
            return $query->whereNull('company_id');
        }

        return $query->withoutGlobalScope('company')->where(
            $query->getModel()->getTable().'.company_id',
            Auth::user()->company_id
        );
    }
}
