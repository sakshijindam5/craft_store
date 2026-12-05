<?php
include_once("Encryption.php");

// If already logged in as Admin via cookie, redirect to index.php
$cookieUid  = $_COOKIE["UserUId"] ?? '';
$cookieType = $_COOKIE["UserType"] ?? '';
$UserUId    = !empty($cookieUid) ? decryptString($cookieUid) : '';
$UserType   = !empty($cookieType) ? decryptString($cookieType) : '';

if (!empty($UserUId) && strtolower($UserType) === 'admin') {
    header("Location: index.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
   <meta charset="UTF-8">
   <meta http-equiv="X-UA-Compatible" content="IE=edge">
   <meta name="viewport" content="width=device-width, initial-scale=1.0">
   <title>Admin Login — Shruti's Craft Store</title>
   
   <!-- Favicon -->
   <link rel="icon" type="image/png" href="../assets/images/favicon.png">
   
   <!-- Bootstrap 5 CSS -->
   <link href="../assets/vendor/bootstrap/bootstrap.min.css" rel="stylesheet">
   <!-- Font Awesome 6 -->
   <link rel="stylesheet" href="../assets/vendor/fontawesome/css/all.min.css">
   <!-- AlertifyJS CSS & JS -->
   <link rel="stylesheet" href="../assets/vendor/alertify/alertify.min.css"/>
   <link rel="stylesheet" href="../assets/vendor/alertify/default.min.css"/>
   <script src="../assets/vendor/alertify/alertify.min.js"></script>

   <style>
      @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap');

      :root {
         --admin-primary: #b86d29;
         --admin-primary-dark: #9c581c;
         --admin-dark: #0f172a;
         --admin-text: #334155;
         --admin-muted: #64748b;
         --admin-body-bg: #fbf7f0;
         --admin-card-bg: #ffffff;
         --admin-border: #ebdcc8;
      }

      * {
         margin: 0;
         padding: 0;
         box-sizing: border-box;
      }

      body {
         background-color: var(--admin-body-bg);
         font-family: 'Inter', 'Plus Jakarta Sans', sans-serif;
         color: var(--admin-text);
         min-height: 100vh;
         display: flex;
         align-items: center;
         justify-content: center;
         padding: 20px;
      }

      .login-card {
         background: var(--admin-card-bg);
         border: 1px solid var(--admin-border);
         border-radius: 16px;
         box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
         width: 100%;
         max-width: 440px;
         padding: 36px 30px;
      }

      .login-header {
         text-align: center;
         margin-bottom: 24px;
      }

      .login-brand-icon {
         width: 56px;
         height: 56px;
         border-radius: 12px;
         background: var(--admin-primary);
         color: #ffffff;
         display: inline-flex;
         align-items: center;
         justify-content: center;
         font-size: 1.6rem;
         margin-bottom: 12px;
         box-shadow: 0 4px 12px rgba(59, 130, 246, 0.25);
      }

      .login-title {
         color: var(--admin-dark);
         font-size: 1.75rem;
         font-weight: 700;
         line-height: 1.2;
         margin-bottom: 4px;
      }

      .login-subtitle {
         font-size: 0.9rem;
         color: var(--admin-muted);
         font-weight: 500;
         margin-bottom: 12px;
      }

      .admin-badge {
         display: inline-flex;
         align-items: center;
         gap: 6px;
         background: #edf2fe;
         color: var(--admin-primary);
         padding: 4px 14px;
         border-radius: 20px;
         font-size: 0.75rem;
         font-weight: 700;
         text-transform: uppercase;
         letter-spacing: 0.5px;
      }

      .form-label {
         font-size: 0.8rem;
         font-weight: 700;
         text-transform: uppercase;
         letter-spacing: 0.5px;
         color: var(--admin-dark);
         margin-bottom: 6px;
      }

      .form-control {
         border: 1px solid var(--admin-border);
         border-radius: 8px;
         padding: 11px 14px;
         font-size: 0.92rem;
         color: var(--admin-text);
         transition: all 0.2s ease;
      }

      .form-control:focus {
         border-color: var(--admin-primary);
         box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.15);
         outline: none;
      }

      .input-group-text {
         background: #ffffff;
         border-color: var(--admin-border);
         cursor: pointer;
         color: var(--admin-muted);
      }

      .btn-login {
         background-color: var(--admin-primary);
         color: #ffffff;
         border: none;
         padding: 12px;
         border-radius: 8px;
         font-weight: 700;
         font-size: 0.95rem;
         width: 100%;
         transition: background-color 0.2s ease;
         display: flex;
         align-items: center;
         justify-content: center;
         gap: 8px;
         margin-top: 10px;
      }

      .btn-login:hover {
         background-color: var(--admin-primary-dark);
         color: #ffffff;
      }

      .alert-msg {
         display: none;
         margin-bottom: 18px;
         padding: 10px 14px;
         border-radius: 8px;
         background: #fee2e2;
         color: #dc2626;
         font-size: 0.85rem;
         font-weight: 600;
         border: 1px solid rgba(220, 38, 38, 0.2);
         text-align: center;
      }

      .back-link {
         display: block;
         text-align: center;
         margin-top: 20px;
         font-size: 0.85rem;
         color: var(--admin-muted);
         text-decoration: none;
         font-weight: 600;
         transition: color 0.2s;
      }
      .back-link:hover {
         color: var(--admin-primary);
      }
   </style>
</head>
<body>

<div class="login-card">
   <div class="login-header">
      <div class="login-brand-icon">
         <i class="fas fa-gift"></i>
      </div>
      <h1 class="login-title">Shruti's Craft Corner</h1>
      <div class="login-subtitle">Management Control Center</div>
      <span class="admin-badge"><i class="fas fa-user-shield"></i> Admin Portal</span>
   </div>
   
   <div class="alert-msg" id="loginAlert"></div>
   
   <form id="adminLoginForm">
      <div class="mb-3">
         <label class="form-label" for="txtUsername">Username or Email <span style="color: #dc2626;">*</span></label>
         <div class="input-group">
            <span class="input-group-text"><i class="fas fa-user"></i></span>
            <input type="text" id="txtUsername" name="txtUsername" class="form-control" required autofocus>
         </div>
      </div>
      
      <div class="mb-4">
         <label class="form-label" for="txtPassword">Password <span style="color: #dc2626;">*</span></label>
         <div class="input-group">
            <span class="input-group-text"><i class="fas fa-lock"></i></span>
            <input type="password" id="txtPassword" name="txtPassword" class="form-control" required>
            <span class="input-group-text" id="togglePassword" title="Show/Hide password">
               <i class="fas fa-eye" id="eyeIcon"></i>
            </span>
         </div>
      </div>
      
      <button type="submit" class="btn-login" id="btnLogin">
         <span id="btnText">Sign In to Dashboard</span>
         <span id="btnSpinner" style="display: none; width: 16px; height: 16px; border: 2px solid #fff; border-top-color: transparent; border-radius: 50%; animation: spin .8s linear infinite;"></span>
      </button>
      
      <a href="../index.php" class="back-link">
         <i class="fas fa-arrow-left me-1"></i> Back to Customer Storefront
      </a>
   </form>
</div>

<!-- jQuery -->
<script src="../assets/vendor/jquery/jquery.min.js"></script>
<script>
$(document).ready(function() {
    if (typeof alertify !== 'undefined') {
        alertify.set('notifier', 'position', 'top-right');
    }

    // Toggle Password Visibility
    $('#togglePassword').on('click', function() {
        var pwd = $('#txtPassword');
        var icon = $('#eyeIcon');
        if (pwd.attr('type') === 'password') {
            pwd.attr('type', 'text');
            icon.removeClass('fa-eye').addClass('fa-eye-slash');
        } else {
            pwd.attr('type', 'password');
            icon.removeClass('fa-eye-slash').addClass('fa-eye');
        }
    });

    // Form Submit
    $('#adminLoginForm').on('submit', function(e) {
        e.preventDefault();
        $('#loginAlert').hide().text('');
        $('#btnText').text('Signing In...');
        $('#btnSpinner').show();
        $('#btnLogin').prop('disabled', true);

        $.ajax({
            url: 'LoginOperation.php',
            type: 'POST',
            data: $(this).serialize(),
            success: function(response) {
                response = response.trim();
                if (response === 'Success') {
                    if (typeof alertify !== 'undefined') {
                        alertify.success('Login successful! Redirecting...');
                    }
                    setTimeout(function() {
                        window.location.href = 'index.php';
                    }, 400);
                } else {
                    if (typeof alertify !== 'undefined') {
                        alertify.error(response);
                    }
                    $('#loginAlert').text(response).fadeIn();
                    $('#btnText').text('Sign In to Dashboard');
                    $('#btnSpinner').hide();
                    $('#btnLogin').prop('disabled', false);
                }
            },
            error: function() {
                var err = 'An error occurred during authentication. Please try again.';
                if (typeof alertify !== 'undefined') {
                    alertify.error(err);
                }
                $('#loginAlert').text(err).fadeIn();
                $('#btnText').text('Sign In to Dashboard');
                $('#btnSpinner').hide();
                $('#btnLogin').prop('disabled', false);
            }
        });
    });
});
</script>

</body>
</html>
