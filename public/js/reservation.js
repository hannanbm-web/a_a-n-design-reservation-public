/**
 * 予約システム共通JavaScript
 * Reservation System
 */

(function() {
    'use strict';

    // 名前空間
    window.RSV = window.RSV || {};

    /**
     * 初期化
     */
    RSV.init = function() {
        RSV.initAlertDismiss();
        RSV.initFormValidation();
        RSV.initMobileNav();
        RSV.initSmoothScroll();
        RSV.initDateInputs();
    };

    /**
     * アラート自動消去
     */
    RSV.initAlertDismiss = function() {
        const alerts = document.querySelectorAll('.rsv-alert-success');
        alerts.forEach(function(alert) {
            setTimeout(function() {
                alert.style.transition = 'opacity 0.3s ease';
                alert.style.opacity = '0';
                setTimeout(function() {
                    alert.remove();
                }, 300);
            }, 5000);
        });
    };

    /**
     * フォームバリデーション
     */
    RSV.initFormValidation = function() {
        const forms = document.querySelectorAll('form');
        forms.forEach(function(form) {
            form.addEventListener('submit', function(e) {
                const requiredFields = form.querySelectorAll('[required]');
                let isValid = true;

                requiredFields.forEach(function(field) {
                    RSV.removeFieldError(field);

                    if (!field.value.trim()) {
                        isValid = false;
                        RSV.showFieldError(field, 'この項目は必須です');
                    }
                });

                // メールアドレスバリデーション
                const emailFields = form.querySelectorAll('input[type="email"]');
                emailFields.forEach(function(field) {
                    if (field.value && !RSV.isValidEmail(field.value)) {
                        isValid = false;
                        RSV.showFieldError(field, '有効なメールアドレスを入力してください');
                    }
                });

                if (!isValid) {
                    e.preventDefault();
                    // 最初のエラーフィールドにフォーカス
                    const firstError = form.querySelector('.rsv-form-group.has-error input, .rsv-form-group.has-error select, .rsv-form-group.has-error textarea');
                    if (firstError) {
                        firstError.focus();
                    }
                }
            });
        });
    };

    /**
     * フィールドエラー表示
     */
    RSV.showFieldError = function(field, message) {
        const formGroup = field.closest('.rsv-form-group');
        if (formGroup) {
            formGroup.classList.add('has-error');

            // 既存のエラーメッセージを削除
            const existingError = formGroup.querySelector('.rsv-field-error');
            if (existingError) {
                existingError.remove();
            }

            // エラーメッセージを追加
            const errorDiv = document.createElement('div');
            errorDiv.className = 'rsv-field-error';
            errorDiv.textContent = message;
            formGroup.appendChild(errorDiv);
        }
    };

    /**
     * フィールドエラー削除
     */
    RSV.removeFieldError = function(field) {
        const formGroup = field.closest('.rsv-form-group');
        if (formGroup) {
            formGroup.classList.remove('has-error');
            const existingError = formGroup.querySelector('.rsv-field-error');
            if (existingError) {
                existingError.remove();
            }
        }
    };

    /**
     * メールアドレスバリデーション
     */
    RSV.isValidEmail = function(email) {
        const pattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return pattern.test(email);
    };

    /**
     * モバイルナビゲーション（既存サイトとの連携）
     */
    RSV.initMobileNav = function() {
        // 既存サイトのモバイルナビはcommon.jsで処理されるため、
        // ここでは予約システム固有の処理のみ
    };

    /**
     * スムーススクロール
     */
    RSV.initSmoothScroll = function() {
        const scrollLinks = document.querySelectorAll('a.scroll[href^="#"]');
        scrollLinks.forEach(function(link) {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('href');
                const target = document.querySelector(targetId);
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    };

    /**
     * 日付入力の初期化
     */
    RSV.initDateInputs = function() {
        const dateInputs = document.querySelectorAll('input[type="date"]');
        dateInputs.forEach(function(input) {
            // 過去日付を選択不可にする（min属性がない場合）
            if (!input.min) {
                const today = new Date();
                const tomorrow = new Date(today);
                tomorrow.setDate(tomorrow.getDate() + 1);
                input.min = RSV.formatDate(tomorrow);
            }
        });
    };

    /**
     * 日付フォーマット（YYYY-MM-DD）
     */
    RSV.formatDate = function(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return year + '-' + month + '-' + day;
    };

    /**
     * 確認ダイアログ
     */
    RSV.confirm = function(message, callback) {
        if (window.confirm(message)) {
            callback();
        }
    };

    /**
     * ローディング表示
     */
    RSV.showLoading = function(button) {
        if (button) {
            button.disabled = true;
            button.dataset.originalText = button.innerHTML;
            button.innerHTML = '<span class="rsv-loading"></span> 処理中...';
        }
    };

    /**
     * ローディング非表示
     */
    RSV.hideLoading = function(button) {
        if (button && button.dataset.originalText) {
            button.disabled = false;
            button.innerHTML = button.dataset.originalText;
        }
    };

    /**
     * AJAX POST リクエスト
     */
    RSV.post = function(url, data, options) {
        options = options || {};

        const formData = new FormData();
        for (const key in data) {
            if (data.hasOwnProperty(key)) {
                formData.append(key, data[key]);
            }
        }

        // CSRFトークンを追加
        const csrfToken = document.querySelector('input[name="csrf_token"]');
        if (csrfToken) {
            formData.append('csrf_token', csrfToken.value);
        }

        return fetch(url, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        })
        .then(function(response) {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(function(data) {
            if (options.success) {
                options.success(data);
            }
            return data;
        })
        .catch(function(error) {
            console.error('Error:', error);
            if (options.error) {
                options.error(error);
            }
            throw error;
        });
    };

    /**
     * 通知表示
     */
    RSV.notify = function(message, type) {
        type = type || 'success';

        const container = document.querySelector('.rsv-content .wrap');
        if (!container) return;

        const alert = document.createElement('div');
        alert.className = 'rsv-alert rsv-alert-' + type;
        alert.textContent = message;
        container.insertBefore(alert, container.firstChild);

        setTimeout(function() {
            alert.style.transition = 'opacity 0.3s ease';
            alert.style.opacity = '0';
            setTimeout(function() {
                alert.remove();
            }, 300);
        }, 5000);
    };

    /**
     * テーブルのレスポンシブ処理
     */
    RSV.initResponsiveTables = function() {
        const tables = document.querySelectorAll('.rsv-table');
        tables.forEach(function(table) {
            const wrapper = document.createElement('div');
            wrapper.className = 'rsv-table-responsive';
            table.parentNode.insertBefore(wrapper, table);
            wrapper.appendChild(table);
        });
    };

    /**
     * ステータスカラー取得
     */
    RSV.getStatusColor = function(status) {
        const colors = {
            'pending': '#a01f24',
            'arranged': '#d4a017',
            'confirmed': '#2c5282',
            'completed': '#666666'
        };
        return colors[status] || '#999999';
    };

    /**
     * ステータスラベル取得
     */
    RSV.getStatusLabel = function(status) {
        const labels = {
            'pending': '申請中',
            'arranged': '役所手配済',
            'confirmed': '日時確定',
            'completed': '完了'
        };
        return labels[status] || status;
    };

    // DOM Ready で初期化
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', RSV.init);
    } else {
        RSV.init();
    }

})();
