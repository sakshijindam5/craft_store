/**
 * Craft Store — Shruti's Craft Corner
 * Client-side UX & Navigation Script — assets/js/script.js
 */

// 1. Preloader Safe Removal
function hidePreloader() {
   const preloader = document.getElementById('preloader');
   if (preloader) {
      preloader.classList.add('preloader-done');
      setTimeout(() => {
         if (preloader && preloader.parentNode) {
            preloader.parentNode.removeChild(preloader);
         }
      }, 400);
   }
}

if (document.readyState === 'complete') {
   hidePreloader();
} else {
   window.addEventListener('load', hidePreloader);
   document.addEventListener('DOMContentLoaded', hidePreloader);
   setTimeout(hidePreloader, 1000); // 1s fallback
}

// 2. Navigation & Account Menu Toggles
document.addEventListener('DOMContentLoaded', function () {
   const userBtn = document.querySelector('#user-btn');
   const userBox = document.querySelector('.header .flex .account-box');
   const menuBtn = document.querySelector('#menu-btn');
   const navbar = document.querySelector('.header .flex .navbar');
   const navBackdrop = document.querySelector('#nav-backdrop');
   const header = document.querySelector('.header');

   function updateHeaderHeight() {
      if (header) {
         document.documentElement.style.setProperty('--header-height', header.offsetHeight + 'px');
      }
   }
   updateHeaderHeight();
   window.addEventListener('resize', updateHeaderHeight, { passive: true });

   function closeNav() {
      if (navbar) navbar.classList.remove('active');
      if (navBackdrop) navBackdrop.classList.remove('active');
      if (menuBtn) {
         const icon = menuBtn.querySelector('i');
         if (icon) { icon.classList.remove('fa-times'); icon.classList.add('fa-bars'); }
      }
      document.body.classList.remove('nav-open');
   }

   function openNav() {
      if (navbar) navbar.classList.add('active');
      if (navBackdrop) navBackdrop.classList.add('active');
      if (userBox) userBox.classList.remove('active');
      if (menuBtn) {
         const icon = menuBtn.querySelector('i');
         if (icon) { icon.classList.remove('fa-bars'); icon.classList.add('fa-times'); }
      }
      document.body.classList.add('nav-open');
   }

   if (userBtn) {
      userBtn.addEventListener('click', function (e) {
         e.stopPropagation();
         if (userBox) userBox.classList.toggle('active');
         closeNav();
      });
   }

   if (menuBtn) {
      menuBtn.addEventListener('click', function (e) {
         e.stopPropagation();
         if (navbar && navbar.classList.contains('active')) {
            closeNav();
         } else {
            openNav();
         }
      });
   }

   const mobileCloseBtn = document.querySelector('#mobile-close-btn');
   if (mobileCloseBtn) {
      mobileCloseBtn.addEventListener('click', function (e) {
         e.stopPropagation();
         closeNav();
      });
   }

   if (navBackdrop) {
      navBackdrop.addEventListener('click', function (e) {
         e.stopPropagation();
         closeNav();
      });
   }

   // Close popups on outside click
   document.addEventListener('click', function (e) {
      if (userBox && !userBox.contains(e.target) && e.target !== userBtn) {
         userBox.classList.remove('active');
      }
      if (navbar && !navbar.contains(e.target) && e.target !== menuBtn && navbar.classList.contains('active')) {
         closeNav();
      }
   });

   // Close on ESC key
   document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
         if (userBox) userBox.classList.remove('active');
         closeNav();
      }
   });

   // Close user dropdown on window scroll
   window.addEventListener('scroll', function () {
      if (userBox && userBox.classList.contains('active')) {
         userBox.classList.remove('active');
      }
   }, { passive: true });
});

// 3. Homepage Slider Script
document.addEventListener('DOMContentLoaded', function () {
   const slider = document.querySelector('.home-slider');
   if (!slider) return;

   const slides = Array.from(slider.querySelectorAll('.slide'));
   const dots = Array.from(slider.querySelectorAll('.dot'));
   const prevBtn = slider.querySelector('.prev');
   const nextBtn = slider.querySelector('.next');

   if (slides.length <= 1) return;

   let current = 0;
   let timer = null;

   function setActive(index) {
      slides.forEach((s, i) => s.classList.toggle('active', i === index));
      dots.forEach((d, i) => d.classList.toggle('active', i === index));
      current = index;
   }

   function next() {
      setActive((current + 1) % slides.length);
   }

   function prev() {
      setActive((current - 1 + slides.length) % slides.length);
   }

   function startAuto() {
      const autoplay = String(slider.dataset.autoplay) === '1';
      const speed = Math.max(1000, parseInt(slider.dataset.speed || '3500', 10));
      if (!autoplay) return;
      stopAuto();
      timer = window.setInterval(next, speed);
   }

   function stopAuto() {
      if (timer) {
         clearInterval(timer);
         timer = null;
      }
   }

   if (prevBtn) {
      prevBtn.addEventListener('click', function (e) {
         e.preventDefault();
         prev();
         startAuto();
      });
   }

   if (nextBtn) {
      nextBtn.addEventListener('click', function (e) {
         e.preventDefault();
         next();
         startAuto();
      });
   }

   dots.forEach(dot => {
      dot.addEventListener('click', function () {
         const idx = parseInt(this.dataset.index || '0', 10);
         setActive(idx);
         startAuto();
      });
   });

   slider.addEventListener('mouseenter', stopAuto);
   slider.addEventListener('mouseleave', startAuto);

   startAuto();
});


// ── Favourites Toggle (AJAX Heart Button) ────────────────────────────────────
function toggleFavorite(btn) {
   const productId = btn.getAttribute('data-product-id');
   if (!productId) return;

   // Prevent double-click
   if (btn.disabled) return;
   btn.disabled = true;

   const formData = new FormData();
   formData.append('ProductId', productId);

   fetch('toggle_favorite.php', {
      method: 'POST',
      body: formData
   })
   .then(function(res) { return res.json(); })
   .then(function(data) {
      btn.disabled = false;

      if (data.status === 'login') {
         window.location.href = 'login.php';
         return;
      }

      if (data.status === 'added') {
         btn.classList.add('fav-btn-active');
         btn.title = 'Remove from Favourites';
         const icon = btn.querySelector('i');
         if (icon) { icon.className = 'fas fa-heart'; }
         showFavToast('Added to Favourites! ❤️', 'success');

      } else if (data.status === 'removed') {
         // If we are on the favourites page, remove the card from the DOM instantly
         const onFavPage = document.body.classList.contains('fav-page')
                        || window.location.pathname.indexOf('favorites.php') !== -1;

         if (onFavPage) {
            // Find the parent .product-card and fade it out
            const card = btn.closest('[id^="fav-card-"]') || btn.closest('.product-card');
            if (card) {
               card.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
               card.style.opacity    = '0';
               card.style.transform  = 'scale(0.95)';
               setTimeout(function() {
                  card.remove();
                  // Check if no cards remain → show empty state
                  const container = document.querySelector('.box-container');
                  if (container && container.querySelectorAll('.product-card').length === 0) {
                     const section = document.querySelector('section.products');
                     if (section) {
                        section.innerHTML =
                           '<div class="empty-state" style="margin:3rem auto;text-align:center;">' +
                           '<i class="fas fa-heart" style="font-size:3.5rem;color:var(--border-color);margin-bottom:1rem;"></i>' +
                           '<h3>No Favourites Yet</h3>' +
                           '<p>Start saving items by clicking the ❤️ on any product.</p>' +
                           '<a href="shop.php" class="btn" style="margin-top:1.25rem;"><i class="fas fa-th"></i> Explore Products</a>' +
                           '</div>';
                     }
                  }
               }, 300);
            }
         } else {
            // On shop/home page — just toggle the heart icon
            btn.classList.remove('fav-btn-active');
            btn.title = 'Add to Favourites';
            const icon = btn.querySelector('i');
            if (icon) { icon.className = 'far fa-heart'; }
         }
         showFavToast('Removed from Favourites', 'info');
      }
   })
   .catch(function() {
      btn.disabled = false;
   });
}

function showFavToast(msg, type) {
   if (typeof alertify !== 'undefined') {
      alertify.set('notifier', 'position', 'top-right');
      if (type === 'success') {
         alertify.success(msg);
      } else {
         alertify.message(msg);
      }
   }
}
