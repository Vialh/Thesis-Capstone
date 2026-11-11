<?php
namespace App\Http\Controllers;
use App\Models\User;
use App\Models\PasswordRecoveryRequest;
use App\Notifications\PasswordRecoveryStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PasswordRecoveryController extends Controller {
    public function create() { return response()->view('auth.forgot-password')->header('Cache-Control','no-store, private'); }
    public function store(Request $request) {
        $values = $request->validate(['email'=>['required','email','max:254']]);
        DB::transaction(function () use ($values) {
            $user = User::where('email',trim($values['email']))->where('role','employee')->where('status','active')->whereNull('archived_at')->lockForUpdate()->first();
            if (!$user) throw ValidationException::withMessages(['email'=>'No active employee account is registered with this email address.']);
            if (PasswordRecoveryRequest::where('user_id',$user->id)->where('status','pending')->exists()) {
                throw ValidationException::withMessages(['email'=>'A recovery request is already pending. Please wait for the administrator to review it.']);
            }
            PasswordRecoveryRequest::create(['user_id'=>$user->id]);
            User::whereIn('role',['admin', 'super_admin'])->where('status','active')->whereNull('archived_at')->each(function ($admin) use ($user) {
                $admin->notify(new PasswordRecoveryStatus($user->name.' requested employee password recovery.', true));
            });
        });
        return back()->with('success','Your request was sent to the administrator. Contact the shop administrator for the result and your temporary password if approved.');
    }
    public function index(Request $request) {
        abort_unless($request->user()->isAdmin(), 403);
        $encrypted = $request->session()->pull('recovery_password');
        return response()->view('admin.accounts.recovery', [
            'requests'=>PasswordRecoveryRequest::with('user')->latest()->paginate(5),
            'temporaryPassword'=>$encrypted ? Crypt::decryptString($encrypted) : null,
            'temporaryEmail'=>$request->session()->pull('recovery_email'),
        ])->header('Cache-Control','no-store, private');
    }
    public function review(Request $request, PasswordRecoveryRequest $recovery) {
        abort_unless($request->user()->isAdmin(), 403);
        $request->merge(['_recovery_id' => (string) $recovery->id]);
        $values = $request->validate(['decision'=>'required|in:approve,reject','current_password'=>'required|current_password']);
        $temporary = DB::transaction(function () use ($request,$values,$recovery) {
            // Match the lock order used when submitting a request.
            $user = User::whereKey($recovery->user_id)->lockForUpdate()->firstOrFail();
            $entry = PasswordRecoveryRequest::whereKey($recovery->id)->lockForUpdate()->firstOrFail();
            if ($entry->status !== 'pending') throw ValidationException::withMessages(['decision'=>'This request has already been reviewed.']);
            if ($user->role !== 'employee' || $user->status !== 'active' || $user->archived_at) throw ValidationException::withMessages(['decision'=>'This employee account is no longer active.']);
            $approve = $values['decision'] === 'approve';
            $entry->update(['status'=>$approve ? 'approved':'rejected','reviewed_by'=>$request->user()->id,'reviewed_at'=>now(),'expires_at'=>$approve ? now()->addHours(24):null]);
            \App\Models\AdminAuditLog::record($approve ? 'password_recovery_approved' : 'password_recovery_rejected', $user->email, $approve ? 'Approved employee password recovery.' : 'Rejected employee password recovery.');
            if (!$approve) {
                $user->notify(new PasswordRecoveryStatus('Your password recovery request was rejected. Contact the shop administrator for assistance.'));
                return null;
            }
            PasswordRecoveryRequest::where('user_id',$user->id)->where('status','approved')->where('id','!=',$entry->id)->update(['status'=>'superseded']);
            $temporary = Str::password(20);
            $user->forceFill(['password'=>$temporary,'must_change_password'=>true,'remember_token'=>Str::random(60)])->save();
            if (config('session.driver') === 'database') DB::table(config('session.table','sessions'))->where('user_id',$user->id)->delete();
            $user->notify(new PasswordRecoveryStatus('Your password recovery request was approved. Obtain your temporary password privately from the shop administrator. It expires in 24 hours.'));
            return $temporary;
        });
        $response = redirect()->route('admin.password-recovery.index')->with('success',$temporary ? 'Request approved. Give the temporary password directly to the employee.' : 'Request rejected. A private notification was sent to the employee.');
        if ($temporary) $response->with('recovery_password',Crypt::encryptString($temporary))->with('recovery_email',$recovery->user->email);
        return $response;
    }
}
