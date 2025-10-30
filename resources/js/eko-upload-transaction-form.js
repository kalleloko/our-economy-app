class UploadTransactionForm {
    init(el, app) {
        this.el = el;
        const data = window.uploadTransactionFormData || null;
        if (!data) {
            return;
        }
        this.fields = data.fields;
        this.mandatoryFields = Object.entries(this.fields)
            .filter(([, field]) => {
                return field.isMandatory && field.isImportable;
            })
            .map(([column, field]) => {
                field.dbName = column;
                return field;
            });

        this.form = this.el.querySelector('[data-form="upload-transactions"]');
        this.selectElements = this.form.querySelectorAll("select");
        this.statusElement = this.form.querySelector('[data-content="status"]');
        this.selectElements.forEach(select => {
            select.addEventListener("change", this.renderForm.bind(this));
        });
        this.renderForm();
    }

    renderForm() {
        this.form.querySelectorAll(".ignore").forEach(el => {
            el.classList.remove("ignore");
        });

        const selectedValues = {};
        this.selectElements.forEach(select => {
            const selectedIndex = select.selectedIndex;
            const selectedOption = select.options[selectedIndex];
            const selectedValue = selectedOption.value;
            selectedValues[selectedValue] = true;
            if (selectedValue === "0") {
                const th = select.closest("th");
                const classSelector = th.classList;
                const allToHide = this.form.querySelectorAll(
                    "td." + classSelector
                );
                allToHide.forEach(td => {
                    td.classList.add("ignore");
                });
            }
        });
        // remove all selected options from each select element
        this.selectElements.forEach(select => {
            select.querySelectorAll("option").forEach(option => {
                const isRepresented = selectedValues[option.value] || false;
                const selectedIndex = select.selectedIndex;
                const selectedOption = select.options[selectedIndex];
                const selectedValue = selectedOption.value;
                const isTheSelectedOption = option.value === selectedValue;
                if (
                    isRepresented &&
                    !isTheSelectedOption &&
                    option.value !== "0"
                ) {
                    option.setAttribute("disabled", "disabled");
                } else {
                    option.removeAttribute("disabled");
                }
            });
        });

        const isValid = this.mandatoryFields.every(field => {
            return selectedValues[field.dbName];
        });
        this.statusElement.innerHTML = "";
        let errorMsg = "";
        if (!isValid) {
            errorMsg = `Välj kolumn till dessa fält:`;
        }
        this.mandatoryFields.forEach(field => {
            const isRepresented = selectedValues[field.dbName] || false;
            if (!isRepresented) {
                errorMsg += `<div class="mandatory-field">${field.name}</div>`;
            }
        });
        if (errorMsg) {
            this.statusElement.innerHTML = `<div class="alert alert-danger" role="alert">${errorMsg}</div>`;
        }
        if (isValid) {
            this.form
                .querySelector('[type="submit"]')
                .removeAttribute("disabled");
        } else {
            this.form
                .querySelector('[type="submit"]')
                .setAttribute("disabled", "disabled");
        }
    }
}
export default new UploadTransactionForm();
