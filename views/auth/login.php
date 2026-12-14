<?php
require_once __DIR__ . '/../layout/header.php';
?>

<div style="min-height: calc(100vh - 200px); display: flex; align-items: center; justify-content: center; padding: 3rem 1.5rem; background: linear-gradient(135deg, var(--color-earth-bg) 0%, var(--color-surface-subtle) 100%);">
  <div class="card" style="max-width: 520px; width: 100%; box-shadow: var(--shadow-xl); border: 1px solid var(--color-border); padding: 2.5rem;">
    <!-- Logo & Title -->
    <div style="text-align: center; margin-bottom: 2rem;">
      <div style="display: inline-flex; align-items: center; justify-content: center; width: 56px; height: 56px; border-radius: var(--radius-lg); background: var(--color-primary-subtle); color: var(--color-primary); font-size: 1.8rem; margin-bottom: 0.75rem;">
        <i class="fa-solid fa-seedling"></i>
      </div>
      <h2 style="font-size: 1.8rem; font-weight: 800; color: var(--color-text-main);">
        Welcome Back to AGRIVA
      </h2>
      <p style="font-size: 0.9rem; color: var(--color-text-muted);">
        Login to manage orders, farm harvests, delivery tasks or administrative controls.
      </p>
    </div>

    <!-- Login Form -->
    <form id="login-form" onsubmit="handleLogin(event)">
      <div class="form-group">
        <label class="form-label">Email, Phone, or Username</label>
        <div style="position: relative;">
          <i class="fa-solid fa-user" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--color-text-light);"></i>
          <input type="text" id="login-id" name="identifier" class="form-control" placeholder="Enter your email, phone, or username" required autofocus style="padding-left: 2.75rem;">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label">Password</label>
        <div style="position: relative;">
          <i class="fa-solid fa-lock" style="position: absolute; left: 1rem; top: 50%; transform: translateY(-50%); color: var(--color-text-light);"></i>
          <input type="password" id="login-pwd" name="password" class="form-control" placeholder="Enter your password" required style="padding-left: 2.75rem;">
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-lg" style="width: 100%; margin-top: 1rem;" id="login-btn">
        <i class="fa-solid fa-arrow-right-to-bracket"></i> Sign In
      </button>
    </form>

    <!-- Register Link -->
    <div style="text-align: center; margin-top: 2rem; font-size: 0.9rem; color: var(--color-text-muted);">
      Don't have an account? 
      <a href="/register" style="font-weight: 700; color: var(--color-primary);">Register Now</a>
    </div>
  </div>
</div>

<script>
async function handleLogin(e) {
  e.preventDefault();
  const btn = document.getElementById('login-btn');
  btn.disabled = true;
  btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Authenticating...';

  const formData = new FormData(document.getElementById('login-form'));

  try {
    const res = await fetch('/api/auth/login', {
      method: 'POST',
      body: formData
    });
    const data = await res.json();

    if (data.success) {
      const msg = data.email_sent && data.email_to
        ? `${data.message} Login alert sent to ${data.email_to}.`
        : data.message;
      AgrivaApp.showToast('success', 'Welcome Back!', msg);
      const urlParams = new URLSearchParams(window.location.search);
      const nextUrl = urlParams.get('redirect');
      const safeNext = (nextUrl && nextUrl.startsWith('/') && !nextUrl.startsWith('//')) ? nextUrl : null;
      setTimeout(() => {
        window.location.href = safeNext || data.redirect || '/';
      }, 700);
    } else {
      AgrivaApp.showToast('error', 'Login Failed', data.message);
      btn.disabled = false;
      btn.innerHTML = '<i class="fa-solid fa-arrow-right-to-bracket"></i> Sign In to AGRIVA';
    }
  } catch (err) {
    AgrivaApp.showToast('error', 'Error', err.message);
    btn.disabled = false;
    btn.innerHTML = '<i class="fa-solid fa-arrow-right-to-bracket"></i> Sign In to AGRIVA';
  }
}
</script>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
