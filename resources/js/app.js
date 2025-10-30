import "./bootstrap";
import "chartjs-adapter-moment";

import Chart from "chart.js/auto";
import EditTransactionController from "./eko-edit-transaction-controller.js";
import EkoModals from "./eko-modals.js";
import UploadTransactionForm from "./eko-upload-transaction-form.js";
import { apiLogin } from "./eko-axios.js";
import { getRelativePosition } from "chart.js/helpers";
import htmlLegendPlugin from "./htmlLegendPlugin.js";

const SEK = new Intl.NumberFormat("sv-SE", {
    style: "currency",
    currency: "SEK"
});

window.app = window.app || {};
window.EditTransactionController = EditTransactionController;
window.app.init = (el, app, customCallback) => {
    EkoModals.init(el, app);
    if (window[customCallback]) {
        window[customCallback].init(el, app);
    }
};
window.app.init(document.body, window.app);

UploadTransactionForm.init(document.body);

// Handle form submission
const loginForm = document.getElementById("login-form");

if (loginForm) {
    loginForm.addEventListener("submit", async event => {
        event.preventDefault();

        const email = document.getElementById("email").value;
        const password = document.getElementById("password").value;

        try {
            const response = await apiLogin({ email, password });
            event.target.submit();
        } catch (error) {
            console.error("Login error:", error);
            // Handle login errors (e.g., display error message to the user)
        }
    });
}

/**
 * Simple object check.
 * @param item
 * @returns {boolean}
 */
function isObject(item) {
    return item && typeof item === "object" && !Array.isArray(item);
}

/**
 * Deep merge two objects.
 * @param target
 * @param ...sources
 */
function mergeDeep(target, ...sources) {
    if (!sources.length) return target;
    const source = sources.shift();

    if (isObject(target) && isObject(source)) {
        for (const key in source) {
            if (isObject(source[key])) {
                if (!target[key]) Object.assign(target, { [key]: {} });
                mergeDeep(target[key], source[key]);
            } else {
                Object.assign(target, { [key]: source[key] });
            }
        }
    }

    return mergeDeep(target, ...sources);
}

for (const [id, data] of Object.entries(window.chartData || {})) {
    const el = document.querySelector(`[data-chart-id="${id}"`);
    if (!el) {
        continue;
    }
    const ctx = el.getContext("2d");
    const chartData = mergeDeep(
        {
            type: "line",
            options: {
                scales: {
                    // xAxes: [{
                    //     type: 'time',
                    //     categoryPercentage: 1.0,
                    //     barPercentage: 1.0,
                    // }],
                    x: {
                        type: "time",
                        time: {
                            tooltipFormat: "MMM YYYY"
                        },
                        grid: {
                            // display: false,
                            // drawOnChartArea: false,
                            // drawTicks: true
                            color: function(context) {
                                const month = new Date(
                                    context.tick?.value || 0
                                ).getMonth();
                                console.log(month);
                                if (month === 0) {
                                    return "#ccc";
                                }
                                return "#eee";
                            }
                        },
                        ticks: {
                            callback: function(val, index) {
                                const month = new Date(val).getMonth();
                                if (month === 0 || month === 6) {
                                    return this.getLabelForValue(val);
                                }
                                return "";
                            }
                        }
                        // stacked: true
                    },
                    y: {
                        type: "linear",
                        position: "left"
                    }
                },
                animation: {
                    duration: 0
                },
                elements: {
                    point: {
                        radius: 0,
                        hitRadius: 10
                    }
                },
                // tooltips: {
                //     enabled: false,
                //     mode: 'label',
                // // },
                // // tooltips: {
                //     mode: 'nearest',
                // }
                // tooltips: {
                //     // Overrides the global setting
                // },
                onClick: e => {
                    const canvasPosition = getRelativePosition(e, myChart);

                    // Substitute the appropriate scale IDs
                    const dataX = myChart.scales.x.getValueForPixel(
                        canvasPosition.x
                    );
                    const date = new Date(dataX);

                    var url = new URL(window.location.href);

                    // If your expected result is "http://foo.bar/?x=1&y=2&x=42"
                    url.searchParams.set(
                        "date",
                        date.toISOString().slice(0, 7)
                    );

                    window.location.href = url.toString();
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    htmlLegend: {
                        // ID of the container to put the legend in
                        containerID: `legend-container-${id}`
                    },
                    tooltip: {
                        mode: "index",
                        padding: 12,
                        bodyFont: {
                            size: 16,
                            family: "Courier New, monospace"
                        },
                        titleFont: {
                            size: 20,
                            textAlign: "center"
                        },
                        callbacks: {
                            label: function(t) {
                                // console.log(t);
                                const value = SEK.format(
                                    parseFloat(
                                        t.formattedValue.replace(",", "")
                                    )
                                ).padStart(15, " ");
                                if (Array.isArray(t.dataset.label)) {
                                    const rows = t.dataset.label.map(
                                        (row, i) => {
                                            return ` ${row.padEnd(15, " ")}`;
                                        }
                                    );
                                    rows[rows.length - 1] += ` ${value}`;
                                    return rows;
                                }
                                const label = t.dataset.label.padEnd(15, " ");
                                return ` ${label} ${value}`;
                            }
                        }
                    }
                }
            },
            plugins: [htmlLegendPlugin]
        },
        data
    );
    // fillColor: "#000000",
    chartData.data.datasets = chartData.data.datasets.map(dataset => {
        if (
            (dataset.fillColor || "") == "gradient" &&
            dataset.backgroundColor
        ) {
            var gradient = ctx.createLinearGradient(0, 0, 0, 400);
            gradient.addColorStop(0, dataset.backgroundColor);
            gradient.addColorStop(0.75, dataset.backgroundColor + "22");
            dataset.backgroundColor = gradient;
            dataset.fill = true;
        }
        return dataset;
    });
    // console.log(chartData);
    var myChart = new Chart(ctx, chartData);
}
