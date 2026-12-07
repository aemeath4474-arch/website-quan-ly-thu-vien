<?php
namespace App\Services;
use App\Models\AuditLog;
use Illuminate\Http\Request;
class AuditService {
 public function record(string $action, ?object $subject=null, ?array $before=null, ?array $after=null, ?int $userId=null): AuditLog {
  $request=request(); return AuditLog::create(['user_id'=>$userId ?? auth()->id(),'action'=>$action,'subject_type'=>$subject ? get_class($subject) : null,'subject_id'=>$subject->id ?? null,'before_data'=>$before,'after_data'=>$after,'ip_address'=>$request instanceof Request ? $request->ip() : null,'user_agent'=>$request instanceof Request ? substr((string)$request->userAgent(),0,1000) : null]);
 }
}
