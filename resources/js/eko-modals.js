import axios from './eko-axios';

class EkoModals {

    init(el, app) {
        // console.log('initing for', el, this);
        this.app = app;

        this.modalEl = document.querySelector('#modal');
        this.allModalLinks = el.querySelectorAll('[data-action="open-modal"]');

        this.addEventlistener();

        if(this.allModalLinks.length === 0) {
            return;
        }
        this.callbacks = this.callbacks || {};
        this.contents = this.contents || {};

        this.allModalLinks.forEach(function(link) {
            link.addEventListener('click', this.openLinkModal.bind(this));
        }.bind(this));
        this.clickedEl = null;

        document.getElementsByClassName('modal-dialog')[0].addEventListener('click', (e) => {
            e.stopPropagation();
        });

        this.modalEl.addEventListener('click', this.close.bind(this));

        if(window.preOpenModal) {
            this.openModal(window.preOpenModal);
            window.preOpenModal = null;
        }
    }

    addEventlistener() {

        const _this = this;

        this.getCloseBtnEl().forEach(function(el) {
            el.addEventListener('keydown', function(e) {
                switch (e.key) {
                    case 'Tab':
                        // e.preventDefault();
                        break;

                    case 'Escape':
                        // $(this).trigger
                        break;
                }
            });
            el.addEventListener('click', function(e){
                _this.close();
            });
        });
    }

    close() {
        document.body.classList.remove('show-modal');
        const backdrop = document.getElementsByClassName('modal-backdrop')[0];
        backdrop && backdrop.remove();

        this.modalEl.classList.remove('show');
        this.modalEl.style.display = 'none';
        document.removeEventListener('keydown', this.closeOnEscapeClick);

        this.getContentEls().forEach(function(el) {
            el.innerHTML = '';
        });

        if(this.clickedEl){
            this.clickedEl.focus();
        }
    }

    closeOnEscapeClick(e) {
        if (e.key == 'Escape') {
            this.close();
        }
    }

    getBodyEl() {
        return document.querySelectorAll('#modal .modal-body')[0];
    }

    getTitleEl() {
        return document.querySelectorAll('#modal .modal-title')[0];
    }

    getFooterEl() {
        return document.querySelectorAll('#modal .modal-footer')[0];
    }

    getFormEl() {
        return document.querySelectorAll('#modal-form')[0];
    }

    getContentEls() {
        return document.querySelectorAll('#modal .modal-body, #modal .modal-title, #modal .modal-footer');
    }

    getCloseBtnEl() {
        return document.querySelectorAll('[data-dismiss="modal"]');
    }

    insertAfter(referenceNode, newNode) {
        referenceNode.parentNode.insertBefore(newNode, referenceNode.nextSibling);
    }

    openLinkModal(e) {
        e.preventDefault();
        const link = e.target.closest('[data-action="open-modal"]');
        this.clickedEl = link;
        const args = {
            controller: link.getAttribute('data-controller'),
            referer: link.getAttribute('href'),
            params: JSON.parse(decodeURIComponent(link.getAttribute('data-params'))),
            formAction: link.getAttribute('data-form-action') || ''
        };
        this.openModal(args);
    };

    openModal({controller, referer, params, formAction}) {
        this.modalEl.classList.add('show');
        const backdrop = document.createElement('div');
        backdrop.classList.add('modal-backdrop', 'fade');

        this.insertAfter(this.modalEl, backdrop);
        this.modalEl.style.display = 'block';

        this.getFormEl().setAttribute('action', formAction);
        const contentEl = this.getBodyEl();
        const titleEl = this.getTitleEl();
        const footerEl = this.getFooterEl();
        contentEl.innerHTML = '';
        document.body.classList.add('show-modal');

        this.getContentEls().forEach(function(el) {
            el.style.opacity = '0';
        });

        contentEl.style.opacity = '1';
        contentEl.innerHTML = `<div class="d-flex justify-content-center"><div class="spinner-border text-secondary text-center" role="status"><!-- <span class="sr-only">Laddar...</span> --></div></div>`;

        const _this = this;
        axios.get(
            '/modal-content',
            {
                params: {
                    controller,
                    params,
                    referer
                },
            }
        ).then(function (response) {

            var data = response.data;
            console.log(data, controller, params, formAction);
            contentEl.innerHTML = data.body;
            titleEl.innerHTML = data.title;
            footerEl.innerHTML = data.footer;
            _this.app.init(_this.modalEl, _this.app, controller.replace(/@.*/, ''));
            setTimeout(function() {
                document.querySelector('#modal').scrollTop = 0;
                _this.getContentEls().forEach(function(el) {
                    el.style.opacity = '1';
                });
                backdrop.classList.add('show');
            }, 10);
            _this.getCloseBtnEl().forEach(function (el) {
                el.focus();
            });
        })
        .catch(function (error) {
            contentEl.innerHTML = 'Något gick fel. Ladda om sidan och försök igen!';
            console.error(error);
        });
    };
}

export default new EkoModals;
