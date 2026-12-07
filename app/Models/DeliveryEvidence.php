<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryEvidence extends Model
{
    protected $table = 'delivery_evidences';

    protected $fillable = [
        'borrow_order_id',
        'uploaded_by',
        'kind',
        'file_path',
        'description',
    ];

    public function borrowOrder()
    {
        return $this->belongsTo(BorrowOrder::class, 'borrow_order_id');
    }
}