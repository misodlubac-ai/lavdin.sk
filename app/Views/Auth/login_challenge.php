<?php

/**
 * View: Auth/login_challenge
 * Two-Factor TOTP Challenge Screen
 *
 * Architectural Role:
 * Two-factor authentication (2FA) verification challenge requiring 6-digit TOTP authenticator code.
 *
 * Layout Mode:
 * Layout/master.php.
 *
 * Upstream Rendering Controller:
 * \App\Controllers\Auth\AuthController::verify2FA() via View::renderPage().
 *
 * Layout & Partial Dependencies:
 * - Master Layout: app/Views/Layout/master.php
 *
 * Expected Context Variables (via View::renderPage() / View::render() extract):
 * @var string|int     $userId                ID of user undergoing 2FA verification
 * @var string|null    $error                 Invalid TOTP code error message
 * @var string         $current_csrf_token    CSRF protection token
 */
?>
<div class="auth-box shadow-lg rounded p-4  mx-auto mt-5" style="max-width: 400px;">
    <h3 class="text-center mb-3">Overenie zariadenia</h3>
    <p class="text-muted text-center">Zaznamenali sme prihlásenie z nového zariadenia. Na váš e-mail sme odoslali overovací kód.</p>
    <div id="challengeError" class="alert alert-danger d-none"></div>
    <form id="challengeForm">
        <?php csrf_field(); ?>
        <input type="hidden" name="token" value="<?= htmlspecialchars($_GET['token'] ?? '') ?>">
        <div class="form-group mb-3">
            <label for="challengeCode" class="form-label">Overovací kód</label>
            <input type="text" name="code" id="challengeCode" class="form-control" required placeholder="123456" autofocus>
        </div>
        <button type="submit" class="btn btn-primary w-100" id="challengeSubmitBtn" style="background: #3b82f6; border-color: #3b82f6;">
            <span class="btn-text">Overiť kód</span>
            <span class="spinner-border spinner-border-sm d-none" role="status" aria-hidden="true"></span>
        </button>
    </form>
</div>

<script>
document.getElementById('challengeForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const btn = document.getElementById('challengeSubmitBtn');
    const spinner = btn.querySelector('.spinner-border');
    const btnText = btn.querySelector('.btn-text');
    const errorDiv = document.getElementById('challengeError');
    
    errorDiv.classList.add('d-none');
    btn.disabled = true;
    spinner.classList.remove('d-none');
    btnText.textContent = 'Overujem...';
    
    const formData = new FormData(this);
    
    try {
        const res = await fetch('/api/auth/verify-login-code', {
            method: 'POST',
            body: formData
        });
        
        const data = await res.json();
        
        if (!data.success) {
            throw new Error(data.message || 'Nesprávny kód');
        }
        
        window.location.href = data.redirect || '/';
    } catch (err) {
        errorDiv.textContent = err.message;
        errorDiv.classList.remove('d-none');
    } finally {
        btn.disabled = false;
        spinner.classList.add('d-none');
        btnText.textContent = 'Overiť kód';
    }
});
</script>
