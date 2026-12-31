// دالة التحكم بشاشة الترحيب (Splash Screen)
// تظهر فقط: 1) أول مرة يفتح فيها الموقع في الجلسة  2) عند الضغط على اللوقو (forceShow = true)
function playSplashScreen(forceShow = false) {
    const splash = document.getElementById('splash-screen');
    if (!splash) return;

    const alreadyShown = sessionStorage.getItem('nabd_splash_shown');

    if (!forceShow && alreadyShown === 'true') {
        splash.style.setProperty('display', 'none', 'important');
        splash.style.setProperty('visibility', 'hidden', 'important');
        splash.style.setProperty('opacity', '0', 'important');
        return;
    }

    sessionStorage.setItem('nabd_splash_shown', 'true');
    splash.style.setProperty('display', 'flex', 'important');
    splash.style.setProperty('visibility', 'visible', 'important');
    splash.style.setProperty('opacity', '1', 'important');

    setTimeout(() => {
        splash.style.setProperty('opacity', '0', 'important');
        setTimeout(() => {
            splash.style.setProperty('visibility', 'hidden', 'important');
            splash.style.setProperty('display', 'none', 'important');
        }, 800);
    }, 2500);
}

// دالة مخصصة للضغط على اللوقو
function triggerLogoSplash(event) {
    if (event) event.preventDefault();
    playSplashScreen(true);
}

function applySplashState() {
    const splash = document.getElementById('splash-screen');
    if (!splash) return;
    if (sessionStorage.getItem('nabd_splash_shown') === 'true') {
        splash.style.setProperty('display', 'none', 'important');
        splash.style.setProperty('visibility', 'hidden', 'important');
        splash.style.setProperty('opacity', '0', 'important');
    } else {
        playSplashScreen(false);
    }
}

// فحص حالة تسجيل الدخول لإخفاء أزرار الدخول/التسجيل وإظهار زر العودة للحساب وتسجيل الخروج
function syncLoggedInSessionUI() {
    fetch('../backend/get_user_info.php', { credentials: 'same-origin' })
        .then(res => res.json())
        .then(data => {
            const user = data && (data.user || data.data);
            if (!data || data.status !== 'success' || !user) return;

            const isHospital = (user.user_type === 'hospital') || (data.user_type === 'hospital');
            const dashboardUrl = isHospital ? 'hospital-dashboard.html' : 'donor-dashboard.html';

            // إخفاء أزرار "تسجيل الدخول" و "إنشاء حساب" في الصفحة الرئيسية
            document.querySelectorAll('a, button').forEach(el => {
                const text = (el.textContent || '').trim();
                const target = (el.getAttribute('data-bs-target') || '') + (el.getAttribute('onclick') || '');
                const isAuthBtn =
                    text === 'تسجيل الدخول' ||
                    text === 'إنشاء حساب' ||
                    target.includes('authModal') ||
                    target.includes('loginModal') ||
                    target.includes('registerModal');

                // نستثني الأزرار الموجودة داخل نافذة المودال نفسها
                if (isAuthBtn && !el.closest('.modal')) {
                    el.style.setProperty('display', 'none', 'important');
                }
            });

            // تحديث أي رابط مخصص للوحة التحكم إن وُجد
            document.querySelectorAll('[data-dashboard-link], .dashboard-return-btn').forEach(el => {
                el.setAttribute('href', dashboardUrl);
                el.style.display = '';
            });

            const onDashboardPage =
                window.location.pathname.endsWith('donor-dashboard.html') ||
                window.location.pathname.endsWith('hospital-dashboard.html');

            const navbar = document.querySelector('.navbar .container, header .container');
            if (navbar && !onDashboardPage && !document.getElementById('quick-dashboard-return-btn')) {
                const actionsWrap = document.createElement('div');
                actionsWrap.id = 'quick-dashboard-actions';
                actionsWrap.className = 'd-flex align-items-center gap-2';

                const returnBtn = document.createElement('a');
                returnBtn.id = 'quick-dashboard-return-btn';
                returnBtn.href = dashboardUrl;
                returnBtn.className = 'btn btn-nabd btn-sm rounded-pill px-3 fw-bold';
                returnBtn.innerHTML = `<i class="fa-solid fa-user me-1"></i> حسابي`;

                const logoutBtn = document.createElement('button');
                logoutBtn.type = 'button';
                logoutBtn.className = 'btn btn-outline-danger btn-sm rounded-pill px-3 fw-bold';
                logoutBtn.innerHTML = `<i class="fa-solid fa-right-from-bracket me-1"></i> تسجيل الخروج`;
                logoutBtn.onclick = () => logoutUser();

                actionsWrap.appendChild(returnBtn);
                actionsWrap.appendChild(logoutBtn);
                navbar.appendChild(actionsWrap);
            }
        })
        .catch(() => {
            // تجاهل الخطأ بصمت إذا لم يكن هناك مستخدم مسجل دخول
        });
}

window.addEventListener('DOMContentLoaded', () => {
    applySplashState();

    // ربط عناصر اللوقو لإظهار السبلاش عند الضغط المباشر عليه
    document.querySelectorAll('.navbar-brand, .logo, [data-splash-logo]').forEach(logoEl => {
        logoEl.addEventListener('click', (e) => {
            const href = (logoEl.getAttribute('href') || '').trim();
            const isHomeLink = href === '' || href === '#' || href.startsWith('javascript') || href.includes('index.html');
            const onHomePage = window.location.pathname.endsWith('/') || window.location.pathname.endsWith('index.html');

            if (isHomeLink && onHomePage) {
                e.preventDefault();
                playSplashScreen(true);
            }
        });
    });

    initCounters();
    fetchBloodRequests(); // جلب طلبات الدم من السيرفر تلقائياً
    syncLoggedInSessionUI();

    // ربط نموذج تسجيل الدخول بالـ fetch لمنع الصفحة البيضاء وتوجيه الطلب حسب النوع المختار
    const loginFormElement = document.getElementById('loginFormElement');
    if (loginFormElement) {
        loginFormElement.addEventListener('submit', function (e) {
            e.preventDefault();

            const isHospital = Boolean(document.getElementById('loginTypeHospital')?.checked);
            const actionUrl = isHospital ? '../backend/login_hospital_process.php' : '../backend/login_process.php';

            const formData = new FormData(this);

            fetch(actionUrl, {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            })
            .then(async response => {
                const rawText = await response.text();
                try {
                    return JSON.parse(rawText);
                } catch (err) {
                    console.error('استجابة غير JSON من الخادم:', rawText);
                    throw new Error('استجابة غير صالحة من الخادم');
                }
            })
            .then(data => {
                if (data && data.status === 'success') {
                    resetAuthForms();

                    const fallbackUrl = isHospital ? 'hospital-dashboard.html' : 'donor-dashboard.html';
                    let targetUrl = data.redirect;

                    if (typeof targetUrl !== 'string' || !targetUrl.trim() || targetUrl.trim() === 'undefined' || targetUrl.trim() === 'null') {
                        targetUrl = fallbackUrl;
                    }

                    window.location.href = targetUrl.trim();
                } else {
                    alert((data && data.message) || 'تعذر تسجيل الدخول، يرجى التحقق من البيانات.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('حدث خطأ أثناء الاتصال بالخادم أو قراءة الاستجابة.');
            });
        });
    }

    // ربط نموذج إنشاء الحساب وتفريغ خاناته عند الإرسال أو الإغلاق
    const registerFormElement = document.querySelector('#auth-register-form form') || document.getElementById('auth-register-form');
    if (registerFormElement && registerFormElement.tagName === 'FORM') {
        registerFormElement.addEventListener('submit', function (e) {
            e.preventDefault();

            const formData = new FormData(this);

            fetch('../backend/register_process.php', {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            })
            .then(async response => {
                const rawText = await response.text();
                try {
                    return JSON.parse(rawText);
                } catch (err) {
                    console.error('استجابة غير JSON من التسجيل:', rawText);
                    throw new Error('استجابة غير صالحة من الخادم');
                }
            })
            .then(data => {
                if (data && data.status === 'success') {
                    alert(data.message || 'تم إنشاء الحساب بنجاح! يمكنك الآن تسجيل الدخول.');
                    resetAuthForms();
                    switchAuthTab('login');
                } else {
                    alert((data && data.message) || 'تعذر إنشاء الحساب، يرجى التحقق من البيانات.');
                }
            })
            .catch(error => {
                console.error('Register Error:', error);
                alert('حدث خطأ أثناء إنشاء الحساب.');
            });
        });
    }

    // تفريغ النماذج عند إغلاق أي مودال مصادقة إن وُجد
    document.querySelectorAll('.modal').forEach(modalEl => {
        modalEl.addEventListener('hidden.bs.modal', () => {
            resetAuthForms();
        });
    });
});

// يضمن عدم ظهور السبلاش عند الرجوع للصفحة من الكاش (Back / Forward)
window.addEventListener('pageshow', () => {
    applySplashState();
});

// دالة لتفريغ جميع حقول تسجيل الدخول وإنشاء الحساب
function resetAuthForms() {
    const containers = ['auth-login-form', 'auth-register-form', 'loginFormElement'];
    containers.forEach(id => {
        const el = document.getElementById(id);
        if (!el) return;
        const form = el.tagName === 'FORM' ? el : el.querySelector('form');
        if (form) {
            form.reset();
        }
        el.querySelectorAll('input, textarea, select').forEach(input => {
            if (input.type === 'checkbox' || input.type === 'radio') {
                input.checked = input.defaultChecked;
            } else if (input.tagName === 'SELECT') {
                input.selectedIndex = 0;
            } else {
                input.value = '';
            }
        });
    });
}

// دالة لجلب طلبات الدم من مجلد backend
function fetchBloodRequests() {
    const requestsList = document.getElementById('requests-list');
    if (!requestsList) return;

    fetch('../backend/get_requests.php', { credentials: 'same-origin' })
        .then(response => response.json())
        .then(data => {
            if (data.status === 'success') {
                requestsList.innerHTML = '';

                const list = data.data || data.requests || [];
                if (list.length === 0) {
                    requestsList.innerHTML = '<div class="col-12 text-center text-muted"><p>لا توجد طلبات دم حالية.</p></div>';
                    return;
                }

                list.forEach(req => {
                    const cardHTML = `
                        <div class="col-md-6 col-lg-4 request-item" data-region="${req.region}" data-blood="${req.blood_type}" data-urgency="${req.urgency_level}">
                            <div class="blood-card p-4">
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <span class="badge bg-danger rounded-pill px-3 py-2">${req.urgency_level}</span>
                                    <div class="blood-badge">${req.blood_type}</div>
                                </div>
                                <h5 class="fw-bold text-dark mb-2">${req.hospital_name}</h5>
                                <p class="text-muted mb-1"><i class="fa-solid fa-location-dot text-primary-red me-2"></i> ${req.region}</p>
                                <p class="text-muted mb-2"><i class="fa-solid fa-droplet text-primary-red me-2"></i> المطلوبة: ${req.units_required} وحدات دم</p>
                                <hr>
                                <div class="d-flex justify-content-between align-items-center">
                                    <small class="text-muted">${req.created_at}</small>
                                    <button class="btn btn-nabd btn-sm" onclick="respondToRequest('${req.hospital_name}', '${req.blood_type}')">تواصل للتبرع</button>
                                </div>
                            </div>
                        </div>
                    `;
                    requestsList.innerHTML += cardHTML;
                });
            }
        })
        .catch(error => console.error('خطأ في جلب البيانات:', error));
}

function initCounters() {
    const counters = document.querySelectorAll('.counter');
    counters.forEach(counter => {
        const updateCount = () => {
            const target = +counter.getAttribute('data-target');
            const count = +counter.innerText.replace(/[^\d]/g, '') || 0;
            const speed = target / 80;

            if (count < target) {
                counter.innerText = Math.ceil(count + speed);
                setTimeout(updateCount, 30);
            } else {
                counter.innerText = target.toLocaleString('ar-EG');
            }
        };
        updateCount();
    });
}

function filterRequests() {
    const region = document.getElementById('filter-region')?.value || 'all';
    const blood = document.getElementById('filter-blood')?.value || 'all';
    const urgency = document.getElementById('filter-urgency')?.value || 'all';

    const items = document.querySelectorAll('.request-item');

    items.forEach(item => {
        const matchRegion = (region === 'all' || item.getAttribute('data-region') === region);
        const matchBlood = (blood === 'all' || item.getAttribute('data-blood') === blood);
        const matchUrgency = (urgency === 'all' || item.getAttribute('data-urgency') === urgency);

        if (matchRegion && matchBlood && matchUrgency) {
            item.style.display = 'block';
        } else {
            item.style.display = 'none';
        }
    });
}

function switchAuthTab(type) {
    const loginBtn = document.getElementById('tab-login-btn');
    const registerBtn = document.getElementById('tab-register-btn');
    const loginForm = document.getElementById('auth-login-form');
    const registerForm = document.getElementById('auth-register-form');

    resetAuthForms();

    if (type === 'login') {
        loginBtn?.classList.add('active');
        registerBtn?.classList.remove('active');
        if (loginForm) loginForm.style.display = 'block';
        if (registerForm) registerForm.style.display = 'none';
    } else {
        registerBtn?.classList.add('active');
        loginBtn?.classList.remove('active');
        if (registerForm) registerForm.style.display = 'block';
        if (loginForm) loginForm.style.display = 'none';
    }
}

function toggleLoginType(type) {
    const identifierLabel = document.getElementById('login-identifier-label');
    const identifierInput = document.getElementById('login-identifier-input');
    const submitBtn = document.getElementById('login-submit-btn');

    if (type === 'donor') {
        if (identifierLabel) identifierLabel.innerText = 'رقم الهاتف أو البريد الإلكتروني للمتبرع';
        if (identifierInput) identifierInput.placeholder = '059xxxxxxx أو donor@example.com';
        if (submitBtn) submitBtn.innerText = 'دخول كـ متبرع';
    } else {
        if (identifierLabel) identifierLabel.innerText = 'الرمز الترخيصي أو البريد الرسمي للمستشفى';
        if (identifierInput) identifierInput.placeholder = 'hospital@health.gov.ps أو رمز الترخيص';
        if (submitBtn) submitBtn.innerText = 'دخول كـ مستشفى / مركز طبي';
    }
}

function toggleRegisterType(type) {
    const donorFields = document.getElementById('donor-fields');
    const nameLabel = document.getElementById('name-label');

    if (type === 'donor') {
        if (donorFields) donorFields.style.display = 'flex';
        if (nameLabel) nameLabel.innerText = 'الاسم الكامل للمتبرع';
    } else {
        if (donorFields) donorFields.style.display = 'none';
        if (nameLabel) nameLabel.innerText = 'اسم المستشفى / المركز الطبي';
    }
}

// دالة تسجيل الخروج العامة
function logoutUser() {
    fetch('../backend/logout.php', { credentials: 'same-origin' })
        .catch(() => {})
        .finally(() => {
            localStorage.removeItem('nabd_user_role');
            window.location.href = 'index.html';
        });
}

// دالة إرسال طلب الدم إلى مجلد backend
function handleCreateRequest(e) {
    e.preventDefault();

    const hospitalInput = document.querySelector('#requestBloodModal input[type="text"]');
    const bloodSelect = document.querySelector('#requestBloodModal select');
    const unitsInput = document.querySelector('#requestBloodModal input[type="number"]');

    const formData = new FormData();
    formData.append('hospital_name', hospitalInput.value);
    formData.append('blood_type', bloodSelect.value);
    formData.append('units', unitsInput.value);
    formData.append('region', 'مدينة غزة');
    formData.append('urgency', 'حرج');

    fetch('../backend/create_request.php', {
        method: 'POST',
        credentials: 'same-origin',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            alert(data.message);
            const modalEl = document.getElementById('requestBloodModal');
            const modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) modal.hide();

            hospitalInput.value = '';
            fetchBloodRequests();
        } else {
            alert('خطأ: ' + data.message);
        }
    })
    .catch(error => {
        console.error('خطأ في الإرسال:', error);
        alert('حدث خطأ أثناء الاتصال بالخادم.');
    });
}

function handleContactSubmit(e) {
    e.preventDefault();
    alert('شكراً لتواصلك معنا! تم استقبال رسالتك وسنرد عليك بأسرع وقت.');
}

function respondToRequest(hospitalName, bloodType) {
    alert(`شكراً لمبادرتك الإنسانية! جاري توجيهك للتواصل المباشر مع طوارئ ${hospitalName} للتبرع بفصيلة ${bloodType}.`);
}