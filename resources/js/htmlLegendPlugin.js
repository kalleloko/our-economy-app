const getOrCreateLegendList = (account, id) => {
    const legendContainer = document.getElementById(id);
    let listContainer = account
        ? legendContainer.querySelector(
              `[data-legend-for-account="${account}"]`
          )
        : legendContainer.querySelector("ul:last-child");

    if (!listContainer) {
        listContainer = document.createElement("ul");
        listContainer.attributes["data-legend-for-account"] = account;

        legendContainer.appendChild(listContainer);
    }

    return listContainer;
};

const escapeHtml = unsafe => {
    return unsafe
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;")
        .replace(/ /g, "-")
        .replace(/[\(\)]/g, "");
};

const htmlLegendPlugin = {
    id: "htmlLegend",
    afterUpdate(chart, args, options) {
        // Reuse the built-in legendItems generator
        const items = chart.options.plugins.legend.labels.generateLabels(chart);
        const legendContainer = document.getElementById(options.containerID);
        legendContainer.innerHTML = "";
        items.forEach(item => {
            const account = Array.isArray(item.text) ? item.text[0] : "";
            const safeAccount = escapeHtml(account);
            const ul = getOrCreateLegendList(safeAccount, options.containerID);

            const li = document.createElement("li");

            li.onclick = () => {
                const { type } = chart.config;
                if (type === "pie" || type === "doughnut") {
                    // Pie and doughnut charts only have a single dataset and visibility is per item
                    chart.toggleDataVisibility(item.index);
                } else {
                    chart.setDatasetVisibility(
                        item.datasetIndex,
                        !chart.isDatasetVisible(item.datasetIndex)
                    );
                }
                chart.update();
            };

            console.log(item, item.x);
            // Color box
            const boxSpan = document.createElement("span");
            boxSpan.classList.add("chart-legend-color-box");
            boxSpan.style.background =
                typeof item.fillStyle === "string"
                    ? item.fillStyle
                    : item.strokeStyle;
            boxSpan.style.borderColor = item.strokeStyle;

            // Text
            const textContainer = document.createElement("p");
            textContainer.style.color = item.fontColor;
            textContainer.style.textDecoration = item.hidden
                ? "line-through"
                : "";
            if (account) {
                const accountTitle = document.createElement("h4");
                accountTitle.append(account);
                const accountLi = document.createElement("li");
                accountLi.appendChild(accountTitle);
                ul.appendChild(accountLi);
            }
            const textValue = account ? item.text[1] : item.text;
            const text = document.createTextNode(textValue);
            textContainer.appendChild(text);

            li.appendChild(boxSpan);
            li.appendChild(textContainer);

            ul.appendChild(li);
        });
    }
};

export default htmlLegendPlugin;
