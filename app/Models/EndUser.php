<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EndUser extends Model
{
    use HasFactory;

    protected $fillable = ['customer_name','customer_number', 'customer_email', 'customer_address', 'customer_place', 'state_id', 'district_id', 'city_id', 'customer_pindcode', 'customer_country','customer_state','customer_district','customer_city','status','created_at', 'updated_at'];

    public $timestamps = true;

    /**
     * Sales Team sees only the end users of complaints assigned to or created by its reporting team.
     */
    public function scopeVisibleToSalesTeam($query)
    {
        $teamIds = salesTeamUserIds();
        if ($teamIds === null) {
            return $query;
        }

        return $query->whereIn('id', Complaint::query()
            ->whereNotNull('end_user_id')
            ->where(fn ($scope) => $scope->whereIn('assign_user', $teamIds)->orWhereIn('created_by', $teamIds))
            ->select('end_user_id'));
    }

    public function pincodeDetails()
    {
        return $this->belongsTo(Pincode::class, 'customer_pindcode', 'id');
    }

    public function state()
    {
        return $this->belongsTo(State::class, 'state_id', 'id');
    }

    public function district()
    {
        return $this->belongsTo(District::class, 'district_id', 'id');
    }

    public function city()
    {
        return $this->belongsTo(City::class, 'city_id', 'id');
    }
}
