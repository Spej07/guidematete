(function() {
    var form = document.getElementById('signin-form');
    if (!form) return;

    form.addEventListener('submit', function(e) {
        e.preventDefault();

        var usernameInput = form.username;
        var passwordInput = form.password;
        var user = usernameInput.value.trim();
        var pass = passwordInput.value.trim();

        if (!user) {
            alert('Please enter your username.');
            usernameInput.focus();
            return;
        }
        if (!pass) {
            alert('Please enter your password.');
            passwordInput.focus();
            return;
        }

        var submitBtn = form.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Signing in...';
        }

        var formData = new FormData(form);

        fetch('signin_api.php', {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(function(response) {
            return response.json();
        })
        .then(function(data) {
            if (data.success) {
                var prevRole = localStorage.getItem('role') || '';
                var prevUserId = localStorage.getItem('userId') || '';
                if (prevRole && prevUserId) {
                    localStorage.removeItem('firstName:' + prevRole + ':' + prevUserId);
                    localStorage.removeItem('lastName:' + prevRole + ':' + prevUserId);
                    localStorage.removeItem('profileName:' + prevRole + ':' + prevUserId);
                    localStorage.removeItem('profileImage:' + prevRole + ':' + prevUserId);
                }
                localStorage.removeItem('touristId');
                localStorage.removeItem('guideId');
                localStorage.removeItem('userReviews');
                localStorage.setItem('userLoggedIn', 'true');
                localStorage.setItem('userId', data.userId);
                localStorage.setItem('role', data.role);
                localStorage.setItem('firstName', data.firstName);
                localStorage.setItem('lastName', data.lastName);
                localStorage.setItem('fullName', data.fullName);
                localStorage.setItem('firstName:' + data.role + ':' + data.userId, data.firstName);
                localStorage.setItem('lastName:' + data.role + ':' + data.userId, data.lastName);
                localStorage.setItem('profileName:' + data.role + ':' + data.userId, data.fullName);
                localStorage.setItem('profileImage:' + data.role + ':' + data.userId, data.profileImage);
                localStorage.setItem('profileImage', data.profileImage);
                if (data.guideId) {
                    localStorage.setItem('guideId', data.guideId);
                }
                if (data.touristId) {
                    localStorage.setItem('touristId', data.touristId);
                }
                window.location.href = data.redirect;
            } else {
                alert(data.error || 'Sign in failed.');
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Sign In';
                }
            }
        })
        .catch(function(err) {
            alert('An error occurred. Please try again.');
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Sign In';
            }
        });
    });
})();
