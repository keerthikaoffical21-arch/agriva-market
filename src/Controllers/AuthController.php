<?php
namespace Agriva\Controllers;

use Agriva\Core\Auth;
use Agriva\Core\Response;
use Agriva\Core\Session;
use Agriva\Models\User;

class AuthController {
    public function login(): void {
        $identifier = trim($_POST['identifier'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if (empty($identifier) || empty($password)) {
            Response::error('Please provide email/phone and password.', 'மின்னஞ்சல்/தொலைபேசி மற்றும் கடவுச்சொல்லை உள்ளிடவும்.');
        }

        $res = Auth::attempt($identifier, $password);
        if ($res['success']) {
            $emailSent = !empty($res['email_result']['sent']);
            Response::success('Login Successful! Welcome back.', 'உள்நுழைவு வெற்றிகரமாக முடிந்தது! நல்வரவு.', [
                'user' => $res['user'],
                'redirect' => $res['redirect'],
                'email_sent' => $emailSent,
                'email_to' => $emailSent ? ($res['user']['email'] ?? null) : null
            ]);
        } else {
            Response::error($res['message_en'], $res['message_ta'], [], 401);
        }
    }

    public function quickLogin(): void {
        $roleOrEmail = trim($_POST['role_or_email'] ?? 'customer');
        $res = Auth::quickLoginByRole($roleOrEmail);

        if ($res['success']) {
            Response::success('Demo Login Successful!', 'டெமோ உள்நுழைவு வெற்றிகரமாக முடிந்தது!', [
                'user' => $res['user'],
                'redirect' => $res['redirect']
            ]);
        } else {
            Response::error($res['message'], $res['message'], [], 400);
        }
    }

    public function registerCustomer(): void {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $city = trim($_POST['city'] ?? 'Coimbatore');
        $pincode = trim($_POST['pincode'] ?? '641001');

        if (empty($fullName) || empty($email) || empty($phone) || empty($password)) {
            Response::error('All required fields must be filled.', 'அனைத்து தேவையான விவரங்களையும் நிரப்பவும்.');
        }

        $res = User::registerCustomer([
            'full_name' => $fullName,
            'email' => $email,
            'phone' => $phone,
            'password' => $password,
            'address' => $address,
            'city' => $city,
            'pincode' => $pincode,
            'language' => Session::getLang()
        ]);

        if ($res['success']) {
            // Auto login
            Auth::attempt($email, $password);
            Response::success($res['message_en'], $res['message_ta'], [
                'redirect' => '/customer/dashboard'
            ]);
        } else {
            Response::error($res['message_en'], $res['message_ta']);
        }
    }

    public function registerFarmer(): void {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = trim($_POST['password'] ?? '');
        $farmName = trim($_POST['farm_name'] ?? '');
        $district = trim($_POST['district'] ?? 'Coimbatore');
        $address = trim($_POST['farm_address'] ?? '');
        $isOrganic = !empty($_POST['is_organic_certified']) ? 1 : 0;
        $upiId = trim($_POST['upi_id'] ?? '');

        if (empty($fullName) || empty($email) || empty($phone) || empty($password) || empty($farmName)) {
            Response::error('All required farmer details must be provided.', 'அனைத்து விவசாயி விவரங்களையும் பூர்த்தி செய்யவும்.');
        }

        $res = User::registerFarmer([
            'full_name' => $fullName,
            'email' => $email,
            'phone' => $phone,
            'password' => $password,
            'farm_name' => $farmName,
            'district' => $district,
            'farm_address' => $address,
            'is_organic_certified' => $isOrganic,
            'upi_id' => $upiId,
            'language' => Session::getLang()
        ]);

        if ($res['success']) {
            Auth::attempt($email, $password);
            Response::success($res['message_en'], $res['message_ta'], [
                'redirect' => '/farmer/dashboard'
            ]);
        } else {
            Response::error($res['message_en'], $res['message_ta']);
        }
    }

    public function logout(): void {
        Auth::logout();
        Response::redirect('/');
    }

    public function switchLanguage(): void {
        $lang = $_POST['lang'] ?? $_GET['lang'] ?? 'en';
        Session::setLang($lang);
        Response::success('Language updated', 'மொழி மாற்றப்பட்டது', ['lang' => $lang]);
    }
}
