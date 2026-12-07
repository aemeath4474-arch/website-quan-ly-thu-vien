<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ReaderProfile extends Model { protected $fillable=['user_id','reader_code','identity_number','date_of_birth','card_status','card_expires_at','verification_note']; protected function casts(): array { return ['date_of_birth'=>'date','card_expires_at'=>'date']; } }
