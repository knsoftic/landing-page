<?php

namespace App\Http\Controllers;

use App\Enums\RequestStatus;
use App\Models\Activity;
use App\Models\Payment;
use App\Models\SubdomainRequest;
use App\Models\User;
use App\Notifications\AddressRequested;
use App\Support\NamePrice;
use App\Support\Picture;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

use function Illuminate\Support\defer;

/** The page where a customer pays for a name: shows the accounts, takes the transaction number. */
class OrderPaymentController extends Controller
{
    private const MAX_PIXELS = 16_000_000;

    public function show(Request $request, SubdomainRequest $order): View|RedirectResponse
    {
        $this->check($request, $order);
        if ($order->status !== RequestStatus::Unpaid) {
            return redirect()->route('services.index');
        }

        return view('services.pay', ['order' => $order, 'methods' => NamePrice::settings()['methods'], 'last' => $order->payment]);
    }

    public function store(Request $request, SubdomainRequest $order): RedirectResponse
    {
        $this->check($request, $order);
        $request->merge(['reference' => Payment::cleanReference($request->input('reference'))]);
        $data = $request->validate([
            'method' => ['required', Rule::in(array_column(NamePrice::settings()['methods'], 'name'))],
            'reference' => ['required', 'string', 'min:4', 'max:60', 'regex:/\A[\pL\pN\/._#-]+\z/u'],
            'sender' => ['required', 'string', 'max:80'],
            'receipt' => ['nullable', 'file', 'max:10240', 'mimes:jpg,png,webp', $this->notTooLarge(...)],
        ], [
            'method.*' => 'Choose how you paid.',
            'reference.required' => 'Write the transaction number. It is in the message or receipt of your payment.',
            'reference.*' => 'This does not look like a transaction number.',
            'sender.required' => 'Write the name on the account you paid from.',
            'receipt.mimes' => 'Use a JPG, PNG or WebP picture.',
            'receipt.max' => 'This picture is larger than 10 MB.',
            'receipt.uploaded' => 'This picture is too large.',
        ]);

        $receipt = $this->keep($request->file('receipt'));
        try {
            $this->send($order, $data, $receipt);
        } catch (ValidationException $problem) {
            Storage::disk('local')->delete(array_filter([$receipt]));
            throw $problem;
        }
        Activity::record('name.paid', detail: $order->address());
        defer(fn () => Notification::send(User::mailableAdmins()->get(), new AddressRequested($order)));

        return redirect()->route('services.index')->with('status', 'Thank you. We check your payment and email you the answer.');
    }

    /** The customer does not want the name any more. */
    public function destroy(Request $request, SubdomainRequest $order): RedirectResponse
    {
        $this->check($request, $order);
        if (SubdomainRequest::whereKey($order->id)->where('status', RequestStatus::Unpaid)->update(['status' => RequestStatus::Cancelled])) {
            Activity::record('name.cancelled', detail: $order->address());
        }

        return redirect()->route('services.index')->with('status', "Your order for {$order->address()} is cancelled.");
    }

    private function check(Request $request, SubdomainRequest $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        SubdomainRequest::closeLate();
        $order->refresh();
    }

    private function send(SubdomainRequest $order, array $data, ?string $receipt): void
    {
        DB::transaction(function () use ($order, $data, $receipt) {
            $sent = SubdomainRequest::whereKey($order->id)->where('status', RequestStatus::Unpaid)->update(['status' => RequestStatus::Pending, 'pay_until' => null]);
            if (! $sent) {
                throw ValidationException::withMessages(['review' => 'This order is closed. Look at My services.']);
            }
            // One payment pays for one name.
            if (Payment::used()->where('reference', $data['reference'])->exists()) {
                throw ValidationException::withMessages(['reference' => 'This transaction number was already used. Check it once more.']);
            }
            $order->payments()->create([
                'amount' => $order->price,
                'currency' => $order->currency,
                'method' => $data['method'],
                'reference' => $data['reference'],
                'sender' => $data['sender'],
                'receipt' => $receipt,
            ]);
        });
        $order->refresh();
    }

    /** A picture with very many pixels needs more memory than the server gives one page. */
    private function notTooLarge(string $field, UploadedFile $file, Closure $fail): void
    {
        [$width, $height] = @getimagesize($file->getRealPath()) ?: [0, 0];
        if (! $width || $width * $height > self::MAX_PIXELS) {
            $fail($width ? 'This photo is too large. Send a screenshot instead.' : 'This picture could not be read. Try another one.');
        }
    }

    /** Kept outside the public folder, because receipts show names and account numbers. */
    private function keep(?UploadedFile $file): ?string
    {
        if (! $file) {
            return null;
        }
        $picture = Picture::convert($file->getRealPath()) ?? throw ValidationException::withMessages(['receipt' => 'This picture could not be read. Try another one.']);
        $path = 'receipts/'.Str::lower(Str::random(30)).'.webp';
        Storage::disk('local')->put($path, $picture);

        return $path;
    }
}
