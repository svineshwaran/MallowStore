<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BusinessProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_name',
        'logo_path',
        'owner_name',
        'mobile',
        'email',
        'address',
        'gst_number',
        'state',
        'city',
        'pincode',
        'invoice_prefix',
        'invoice_footer_text',
        'currency_code',
        'currency_symbol',
        'default_low_stock_threshold',
    ];

    protected function casts(): array
    {
        return [
            'default_low_stock_threshold' => 'integer',
        ];
    }

    /**
     * Snapshot stored on each generated invoice so later profile edits
     * never alter historical invoices.
     */
    public function toInvoiceSnapshot(): array
    {
        return [
            'business_name' => $this->business_name,
            'logo_path' => $this->logo_path,
            'owner_name' => $this->owner_name,
            'mobile' => $this->mobile,
            'email' => $this->email,
            'address' => $this->address,
            'gst_number' => $this->gst_number,
            'state' => $this->state,
            'city' => $this->city,
            'pincode' => $this->pincode,
            'invoice_prefix' => $this->invoice_prefix,
            'invoice_footer_text' => $this->invoice_footer_text,
            'currency_code' => $this->currency_code,
            'currency_symbol' => $this->currency_symbol,
        ];
    }
}
