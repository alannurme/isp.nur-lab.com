<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'company_id',
        'reseller_id',
        'role',
        'username',
        'password',
        'password_raw',
        'fullname',
        'email',
        'phone',
        'balance',
        'status',
        'created_at',
        'address',
        'connection_type',
        'router_id',
        'expiry_date',
        'microtik_id',
        'last_router_id',
        'created_by',
        'mac_address',
        'sync_required',
        'last_sync_error',
        'last_attempted_mac',
        'alert_sent_expiry_date',
        'wallet_balance',
        'referral_code',
        'lat',
        'lng',
        'kyc_status',
        'nid_front',
        'nid_back',
        'kyc_notes',
        'last_online',
        'ip_address',
        'zone_id'
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    // Dates
    protected $useTimestamps = false;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';

    public function findByUsername(string $username, ?int $companyId = null): ?array
    {
        $builder = $this->where('username', $username);
        if ($companyId !== null) {
            $builder->where('company_id', $companyId);
        }
        return $builder->first();
    }
}
