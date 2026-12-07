<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\EcomAddress;
use App\Models\EcomCustomer;
use App\Models\EcomOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function loginForm()
    {
        if (Auth::guard('ecom')->check()) {
            return redirect()->route('shop.account.orders');
        }

        return view('shop.account.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (Auth::guard('ecom')->attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();

            return redirect()->intended(route('shop.account.orders'))->with('success', 'Welcome back.');
        }

        return back()->withInput($request->only('email'))->withErrors(['email' => 'These credentials do not match our records.']);
    }

    public function registerForm()
    {
        if (Auth::guard('ecom')->check()) {
            return redirect()->route('shop.account.orders');
        }

        return view('shop.account.register');
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:180|unique:ecom_customers,email',
            'phone' => 'nullable|string|max:30',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $customer = EcomCustomer::create($data);
        Auth::guard('ecom')->login($customer);
        $request->session()->regenerate();

        return redirect()->route('shop.account.orders')->with('success', 'Your account has been created.');
    }

    public function logout(Request $request)
    {
        // Sirf storefront customer ka login hatao. Session invalidate na karo,
        // warna software (admin) ka login bhi isi browser me khatam ho jata hai.
        Auth::guard('ecom')->logout();
        $request->session()->regenerate();
        $request->session()->regenerateToken();

        return redirect()->route('shop.home');
    }

    public function profile()
    {
        return view('shop.account.profile', ['customer' => Auth::guard('ecom')->user()]);
    }

    public function updateProfile(Request $request)
    {
        $customer = Auth::guard('ecom')->user();

        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => ['required', 'email', 'max:180', Rule::unique('ecom_customers', 'email')->ignore($customer->id)],
            'phone' => 'nullable|string|max:30',
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $customer->update($data);

        return back()->with('success', 'Your details have been updated.');
    }

    public function orders()
    {
        $orders = EcomOrder::with('items')
            ->where('ecom_customer_id', Auth::guard('ecom')->id())
            ->latest()->paginate(10);

        return view('shop.account.orders', compact('orders'));
    }

    public function order(string $number)
    {
        $order = EcomOrder::with('items')->where('order_number', $number)->firstOrFail();
        abort_unless((int) $order->ecom_customer_id === (int) Auth::guard('ecom')->id(), 403);

        return view('shop.account.order', compact('order'));
    }

    public function addresses()
    {
        $customer = Auth::guard('ecom')->user();
        $addresses = $customer->addresses()->latest()->get();

        return view('shop.account.addresses', compact('customer', 'addresses'));
    }

    public function storeAddress(Request $request)
    {
        $data = $request->validate([
            'label' => 'nullable|string|max:40',
            'name' => 'required|string|max:120',
            'phone' => 'required|string|max:30',
            'city' => 'required|string|max:80',
            'address' => 'required|string|max:1000',
        ]);

        $customer = Auth::guard('ecom')->user();
        $data['is_default'] = $request->boolean('is_default') || $customer->addresses()->count() === 0;

        if ($data['is_default']) {
            $customer->addresses()->update(['is_default' => false]);
        }

        $customer->addresses()->create($data);

        return back()->with('success', 'Address saved.');
    }

    public function deleteAddress(EcomAddress $address)
    {
        abort_unless((int) $address->ecom_customer_id === (int) Auth::guard('ecom')->id(), 403);
        $address->delete();

        return back()->with('success', 'Address removed.');
    }

    public function defaultAddress(EcomAddress $address)
    {
        abort_unless((int) $address->ecom_customer_id === (int) Auth::guard('ecom')->id(), 403);
        Auth::guard('ecom')->user()->addresses()->update(['is_default' => false]);
        $address->update(['is_default' => true]);

        return back()->with('success', 'Default address updated.');
    }

    public function forgotForm()
    {
        return view('shop.account.forgot');
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $status = Password::broker('ecom_customers')->sendResetLink($request->only('email'));

        return $status === Password::RESET_LINK_SENT
            ? back()->with('success', 'We have emailed your password reset link.')
            : back()->withInput()->withErrors(['email' => __($status)]);
    }

    public function resetForm(string $token, Request $request)
    {
        return view('shop.account.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $status = Password::broker('ecom_customers')->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (EcomCustomer $customer, string $password) {
                $customer->forceFill(['password' => Hash::make($password)])->save();
            }
        );

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('shop.account.login')->with('success', 'Your password has been reset.')
            : back()->withInput()->withErrors(['email' => __($status)]);
    }
}
