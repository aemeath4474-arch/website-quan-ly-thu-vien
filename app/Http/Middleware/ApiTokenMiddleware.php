<?php
namespace App\Http\Middleware;
use App\Models\ApiAccessToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
class ApiTokenMiddleware {
 public function handle(Request $request, Closure $next): Response {
  $plain=(string)$request->bearerToken(); if ($plain==='') return response()->json(['message'=>'Unauthenticated'],401);
  $token=ApiAccessToken::where('token_hash',hash('sha256',$plain))->first();
  if (!$token || ($token->expires_at && $token->expires_at->isPast())) return response()->json(['message'=>'Token không hợp lệ hoặc đã hết hạn'],401);
  $token->forceFill(['last_used_at'=>now()])->save(); $apiUser=$token->user()->first(); auth()->setUser($apiUser); $request->setUserResolver(fn () => $apiUser); $request->attributes->set('api_token_record',$token);
  return $next($request);
 }
}
