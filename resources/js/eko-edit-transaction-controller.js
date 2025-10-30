class EditTransactionController {

    init(el, app) {
        this.tableEl = el.querySelectorAll('.transactions')[0];
        this.similarTransactionRows = el.querySelectorAll('.transactions tr');
        this.similarTransactionLinks = el.querySelectorAll('.transactions a');
        const toggleAllEl = el.querySelectorAll('#toggleAllSimilarTransactions')[0];
        if( toggleAllEl ) {
            toggleAllEl.addEventListener('click', this.toggleAllSimilarTransactions.bind(this));
        }

        this.similarTransactionLinks.forEach((link) => {
            link.addEventListener('click', this.preventDefault.bind(this));
        });
        this.similarTransactionRows.forEach((row) => {
            row.addEventListener('click', e => {
                this.toggleTransactionOnRow(row)
            });
        });
        this.tableEl.querySelectorAll('input[type="checkbox"]').forEach((cb) => {
            cb.addEventListener('click', this.preventDefault.bind(this));
        });
        this.similarTransactionsTogglers = el.querySelectorAll('[data-action="toggle-similar-transactions"]');
        this.similarTransactionsTogglers.forEach((cb) => {
            cb.addEventListener('click', this.toggleSimilarTransactionsTable.bind(this));
        });
        this.similarTransactionsList = el.querySelectorAll('.similar-transactions-list')[0];
    }

    preventDefault(e) {
        e.preventDefault();
        e.stopPropagation();
    }

    toggleTransactionOnRow(row) {
        const cb = row.querySelectorAll('input[type="checkbox"]')[0];
        cb.checked = !cb.checked;
    }

    toggleAllSimilarTransactions(e) {
        this.similarTransactionRows.forEach((row) => {
            const cb = row.querySelectorAll('input[type="checkbox"]')[0];
            cb.checked = !cb.checked;
        });
    }

    toggleSimilarTransactionsTable(e){
        const anyIsChecked = Array.from(this.similarTransactionsTogglers).reduce((acc, cb) => {
            if(cb.getAttribute('id')=== ''){
                return acc;
            }
            acc = acc || !!cb.checked;
            return acc;
        }, false);

        if(anyIsChecked) {
            this.showSimilarTransactionsTable();
        } else {
            this.hideSimilarTransactionsTable();
        }
    }

    showSimilarTransactionsTable() {
        this.similarTransactionsList.classList.remove('d-none');
    }

    hideSimilarTransactionsTable() {
        this.similarTransactionsList.classList.add('d-none');
    }

}
export default new EditTransactionController;
