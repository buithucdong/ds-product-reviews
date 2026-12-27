(function () {
  'use strict';

  var container = document.getElementById('ds-reviews');
  if (!container) return;

  var POST_ID = ds_reviews.post_id || container.dataset.postId;
  var AJAX = ds_reviews.ajax_url;
  var NONCE = ds_reviews.nonce;
  var i18n = ds_reviews.i18n || {};

  var selectedRating = 0;
  var selectedFiles = [];

  // ── Helpers ──

  function escHTML(str) {
    var d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
  }

  function starsHTML(rating, extraClass) {
    var cls = 'ds-reviews-stars' + (extraClass ? ' ' + extraClass : '');
    var html = '<div class="' + cls + '">';
    for (var i = 1; i <= 5; i++) {
      if (i <= Math.floor(rating)) {
        html += '<span class="filled">&#9733;</span>';
      } else if (i - 0.5 <= rating) {
        html += '<span class="half">&#9733;</span>';
      } else {
        html += '<span>&#9733;</span>';
      }
    }
    html += '</div>';
    return html;
  }

  function formatDate(dateStr) {
    var d = new Date(dateStr);
    var day = ('0' + d.getDate()).slice(-2);
    var month = ('0' + (d.getMonth() + 1)).slice(-2);
    var year = d.getFullYear();
    return day + '/' + month + '/' + year;
  }

  // ── Render stats ──

  function renderStats(stats) {
    container.querySelector('.ds-reviews-stats__avg').textContent = stats.average;
    container.querySelector('.ds-reviews-stats__count').textContent = stats.total + ' ' + (i18n.reviews || 'Đánh giá');

    var avgStars = container.querySelector('.ds-reviews-stars--avg');
    if (avgStars) {
      avgStars.outerHTML = starsHTML(stats.average, 'ds-reviews-stars--avg');
    }

    var barsHTML = '';
    for (var i = 5; i >= 1; i--) {
      var pct = stats.breakdown[i] || 0;
      barsHTML +=
        '<div class="ds-reviews-bar">' +
          '<span class="ds-reviews-bar__label">' + i + '</span>' +
          '<div class="ds-reviews-bar__track">' +
            '<div class="ds-reviews-bar__fill" style="width:' + pct + '%"></div>' +
          '</div>' +
          '<span class="ds-reviews-bar__pct">' + pct + '%</span>' +
        '</div>';
    }
    container.querySelector('.ds-reviews-stats__bars').innerHTML = barsHTML;
  }

  // ── Render reviews ──

  function renderReviews(reviews) {
    var wrap = container.querySelector('.ds-reviews-items');
    if (!reviews.length) {
      wrap.innerHTML = '<div class="ds-reviews-empty">' + escHTML(i18n.no_reviews || 'Chưa có đánh giá nào. Hãy là người đầu tiên!') + '</div>';
      return;
    }

    wrap.innerHTML = reviews.map(function (r) {
      var initials = r.name.charAt(0).toUpperCase();
      var date = formatDate(r.date);
      var badge = r.is_buyer
        ? '<span class="ds-reviews-card__badge">&#10003; ' + escHTML(i18n.buyer_badge || 'Người mua hàng') + '</span>'
        : '';

      var imagesHTML = '';
      if (r.images && r.images.length) {
        imagesHTML = '<div class="ds-reviews-card__images">';
        r.images.forEach(function (img) {
          imagesHTML += '<img class="ds-reviews-card__img" src="' + escHTML(img.thumb) + '" data-full="' + escHTML(img.full) + '" alt="" />';
        });
        imagesHTML += '</div>';
      }

      return (
        '<div class="ds-reviews-card">' +
          '<div class="ds-reviews-card__header">' +
            '<div class="ds-reviews-card__avatar">' + initials + '</div>' +
            '<div class="ds-reviews-card__info">' +
              '<div class="ds-reviews-card__name">' + escHTML(r.name) + '</div>' +
              '<div class="ds-reviews-card__date">' + date + '</div>' +
            '</div>' +
            '<div class="ds-reviews-card__meta">' +
              badge +
              '<div class="ds-reviews-card__rating">' +
                '<span>&#9733;</span> ' + r.rating +
              '</div>' +
            '</div>' +
          '</div>' +
          '<div class="ds-reviews-card__content">' + escHTML(r.content) + '</div>' +
          imagesHTML +
        '</div>'
      );
    }).join('');
  }

  // ── Fetch reviews ──

  function loadReviews(filter) {
    filter = filter || 'latest';
    var form = new FormData();
    form.append('action', 'ds_get_reviews');
    form.append('post_id', POST_ID);
    form.append('filter', filter);

    fetch(AJAX, { method: 'POST', body: form })
      .then(function (res) { return res.json(); })
      .then(function (json) {
        if (json.success) {
          renderStats(json.data.stats);
          renderReviews(json.data.reviews);
        }
      })
      .catch(function (err) { console.error(err); });
  }

  // ── Filter tabs ──

  container.querySelectorAll('.ds-reviews-filter').forEach(function (btn) {
    btn.addEventListener('click', function () {
      container.querySelectorAll('.ds-reviews-filter').forEach(function (b) {
        b.classList.remove('active');
      });
      this.classList.add('active');
      loadReviews(this.dataset.filter);
    });
  });

  // ── Modal ──

  function toggleModal(open) {
    var modal = document.getElementById('dsReviewModal');
    modal.classList.toggle('open', open);
    if (!open) {
      document.getElementById('dsRevMsg').textContent = '';
    }
  }

  container.querySelectorAll('[data-action="open-modal"]').forEach(function (btn) {
    btn.addEventListener('click', function () { toggleModal(true); });
  });

  container.querySelectorAll('[data-action="close-modal"]').forEach(function (btn) {
    btn.addEventListener('click', function () { toggleModal(false); });
  });

  // Close modal on backdrop click
  var modal = document.getElementById('dsReviewModal');
  if (modal) {
    modal.addEventListener('click', function (e) {
      if (e.target === modal) toggleModal(false);
    });
  }

  // ── Rating input ──

  var ratingEl = document.getElementById('dsRevRating');
  if (ratingEl) {
    ratingEl.querySelectorAll('span').forEach(function (s) {
      s.addEventListener('click', function () {
        selectedRating = parseInt(this.dataset.v);
        updateRatingDisplay(selectedRating);
      });
      s.addEventListener('mouseenter', function () {
        updateRatingDisplay(parseInt(this.dataset.v));
      });
    });
    ratingEl.addEventListener('mouseleave', function () {
      updateRatingDisplay(selectedRating);
    });
  }

  function updateRatingDisplay(val) {
    ratingEl.querySelectorAll('span').forEach(function (sp, i) {
      sp.classList.toggle('on', i < val);
    });
  }

  // ── Image upload preview ──

  var fileInput = document.getElementById('dsRevImages');
  var previewContainer = document.getElementById('dsRevImgPreview');

  if (fileInput) {
    fileInput.addEventListener('change', function () {
      var maxImages = parseInt(i18n.max_images_count) || 3;
      var newFiles = Array.from(this.files);

      // Enforce limit
      if (selectedFiles.length + newFiles.length > maxImages) {
        var msg = (i18n.max_images || 'Chỉ được tải tối đa {n} ảnh.').replace('{n}', maxImages);
        alert(msg);
        this.value = '';
        return;
      }

      newFiles.forEach(function (file) {
        selectedFiles.push(file);
      });
      this.value = '';
      renderImagePreviews();
    });
  }

  function renderImagePreviews() {
    if (!previewContainer) return;
    previewContainer.innerHTML = '';

    selectedFiles.forEach(function (file, idx) {
      var thumb = document.createElement('div');
      thumb.className = 'ds-reviews-upload__thumb';

      var img = document.createElement('img');
      img.src = URL.createObjectURL(file);

      var removeBtn = document.createElement('button');
      removeBtn.className = 'ds-reviews-upload__remove';
      removeBtn.type = 'button';
      removeBtn.innerHTML = '&times;';
      removeBtn.addEventListener('click', function () {
        selectedFiles.splice(idx, 1);
        renderImagePreviews();
      });

      thumb.appendChild(img);
      thumb.appendChild(removeBtn);
      previewContainer.appendChild(thumb);
    });
  }

  // ── Submit ──

  var submitBtn = document.getElementById('dsRevSubmit');
  if (submitBtn) {
    submitBtn.addEventListener('click', function () {
      var name = document.getElementById('dsRevName').value.trim();
      var content = document.getElementById('dsRevContent').value.trim();
      var msg = document.getElementById('dsRevMsg');

      if (!name || !content || !selectedRating) {
        msg.className = 'ds-reviews-modal__msg error';
        msg.textContent = i18n.fill_all || 'Vui lòng điền đầy đủ thông tin và chọn đánh giá sao.';
        return;
      }

      var btn = this;
      btn.disabled = true;
      btn.textContent = i18n.submitting || 'Đang gửi...';

      var form = new FormData();
      form.append('action', 'ds_submit_review');
      form.append('nonce', NONCE);
      form.append('post_id', POST_ID);
      form.append('name', name);
      form.append('content', content);
      form.append('rating', selectedRating);

      selectedFiles.forEach(function (file) {
        form.append('images[]', file);
      });

      fetch(AJAX, { method: 'POST', body: form })
        .then(function (res) { return res.json(); })
        .then(function (json) {
          btn.disabled = false;
          btn.textContent = i18n.submit || 'Gửi đánh giá';

          if (json.success) {
            msg.className = 'ds-reviews-modal__msg success';
            msg.textContent = json.data;
            document.getElementById('dsRevName').value = '';
            document.getElementById('dsRevContent').value = '';
            selectedRating = 0;
            selectedFiles = [];
            if (previewContainer) previewContainer.innerHTML = '';
            updateRatingDisplay(0);
            setTimeout(function () {
              toggleModal(false);
              loadReviews();
            }, 1500);
          } else {
            msg.className = 'ds-reviews-modal__msg error';
            msg.textContent = json.data || 'Có lỗi xảy ra.';
          }
        })
        .catch(function () {
          btn.disabled = false;
          btn.textContent = i18n.submit || 'Gửi đánh giá';
          msg.className = 'ds-reviews-modal__msg error';
          msg.textContent = i18n.connection_error || 'Lỗi kết nối. Vui lòng thử lại.';
        });
    });
  }

  // ── Lightbox ──

  var lightbox = document.getElementById('dsReviewLightbox');
  var lightboxImg = lightbox ? lightbox.querySelector('.ds-reviews-lightbox__img') : null;
  var lightboxClose = lightbox ? lightbox.querySelector('.ds-reviews-lightbox__close') : null;

  container.addEventListener('click', function (e) {
    if (e.target.classList.contains('ds-reviews-card__img')) {
      var fullSrc = e.target.dataset.full;
      if (fullSrc && lightbox && lightboxImg) {
        lightboxImg.src = fullSrc;
        lightbox.classList.add('open');
      }
    }
  });

  if (lightbox) {
    lightbox.addEventListener('click', function (e) {
      if (e.target === lightbox || e.target === lightboxClose) {
        lightbox.classList.remove('open');
        lightboxImg.src = '';
      }
    });
  }

  // ── Init ──
  loadReviews();
})();
