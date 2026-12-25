<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Setting;
use App\Support\ServerMail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class EmailSettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.email', ['smtp' => Setting::read('smtp')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $old = Setting::read('smtp');
        $data = $request->validate([
            'host' => ['required', 'string', 'max:255', 'regex:/\A[A-Za-z0-9.-]+\z/'],
            'port' => ['required', 'integer', Rule::in([587, 465, 2525])],
            'username' => ['required', 'string', 'max:255'],
            'smtp_password' => [$old ? 'nullable' : 'required', 'string', 'max:255'],
            'from' => ['required', 'email', 'max:255'],
        ], [
            'host.regex' => 'Enter only the server name, for example smtp.gmail.com.',
            'smtp_password.required' => 'Enter the password of the email account.',
        ]);

        // The saved password belongs to the saved account, so it is not sent to a different server.
        $sameAccount = $old && $old['host'] === $data['host'] && $old['username'] === $data['username'];
        if (! isset($data['smtp_password']) && ! $sameAccount) {
            throw ValidationException::withMessages(['smtp_password' => 'Enter the password of this email account.']);
        }

        $smtp = [
            'host' => $data['host'],
            'port' => (int) $data['port'],
            'username' => $data['username'],
            'password' => $data['smtp_password'] ?? $old['password'],
            'from' => $data['from'],
        ];

        try {
            // Logs in without sending anything, so a wrong password shows up here.
            $transport = ServerMail::account($smtp);
            $transport->start();
            $transport->stop();
        } catch (TransportExceptionInterface $error) {
            throw ValidationException::withMessages([
                'host' => 'The mail server did not accept this: '.Str::limit($error->getMessage(), 200),
            ]);
        }

        Setting::updateOrCreate(['key' => 'smtp'], ['value' => $smtp]);

        Activity::record('smtp.changed');

        return back()->with('status', "Saved. The login works, and emails now go out from {$smtp['from']}.");
    }

    public function destroy(): RedirectResponse
    {
        Setting::whereKey('smtp')->delete();
        Activity::record('smtp.changed');

        return back()->with('status', 'Removed. Emails go through the server itself again.');
    }
}
