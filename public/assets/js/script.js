const WHATTOMINE_URL = "https://whattomine.com/coins/";

// Same contract as formatCoinNumber() in includes/functions.php: fixed
// decimals, "," grouping, and null when the stat is missing or not finite.
// The poll used to write $NaN, drop separators, and round difficulty by locale.
function formatCoinNumber(value, decimals) {
    if (typeof value === 'string') {
        value = value.trim();
    }
    if (typeof value === 'number') {
        if (!Number.isFinite(value)) {
            return null;
        }
    } else if (typeof value === 'string') {
        if (!/^[+-]?(?:\d+\.?\d*|\.\d+)(?:[eE][+-]?\d+)?$/.test(value)) {
            return null;
        }
        value = Number(value);
        if (!Number.isFinite(value)) {
            return null;
        }
    } else {
        return null;
    }

    const places = decimals | 0;
    if (places < 0 || places > 100) {
        return null;
    }
    const negative = value < 0;
    const fixed = Math.abs(value).toFixed(places);
    if (fixed.indexOf('e') !== -1 || fixed.indexOf('E') !== -1) {
        return null;
    }
    const parts = fixed.split('.');
    parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    return (negative ? '-' : '') + parts.join('.');
}

function coinProfitabilityText(value) {
    const formatted = formatCoinNumber(value, 5);
    return formatted === null ? 'n/a' : '$' + formatted + '/day';
}

function coinDifficultyText(value) {
    const formatted = formatCoinNumber(value, 10);
    return formatted === null ? 'n/a' : formatted;
}

// Compare the decoded attribute. A selector built from the coin name throws
// when that name contains a quote or a backslash, and then no card updates.
function findCoinCard(root, coin) {
    const wanted = String(coin);
    const cards = root.querySelectorAll('.coin-card[data-coin]');
    for (let i = 0; i < cards.length; i++) {
        if (cards[i].getAttribute('data-coin') === wanted) {
            return cards[i];
        }
    }
    return null;
}

// The Explorer control used to start at href="#" with target=_blank, so a
// click opened another copy of the calculator. Point it at a safe coin URL,
// or take the link away when that URL was rejected.
function syncExplorerButton(select) {
    if (typeof document === 'undefined') {
        return;
    }
    const btn = document.getElementById('explorer_btn');
    if (!btn) {
        return;
    }
    const option = select && select.options ? select.options[select.selectedIndex] : null;
    const href = option ? option.getAttribute('data-href') : null;
    const safe = typeof href === 'string' && /^https?:\/\//i.test(href) && href !== '#';
    if (safe) {
        btn.setAttribute('href', href);
        btn.setAttribute('target', '_blank');
        btn.setAttribute('rel', 'noopener noreferrer');
        btn.removeAttribute('aria-disabled');
        btn.removeAttribute('role');
        btn.classList.remove('disabled');
        return;
    }
    btn.removeAttribute('href');
    btn.removeAttribute('target');
    btn.removeAttribute('rel');
    btn.setAttribute('aria-disabled', 'true');
    btn.setAttribute('role', 'link');
    btn.classList.add('disabled');
}

function applyCoinPoll(data) {
    const coins = data && data.data;
    if (!coins || typeof coins !== 'object') {
        return;
    }

    const coinSummaries = document.getElementById('coin-summaries');
    if (coinSummaries) {
        Object.keys(coins).forEach(coin => {
            const info = coins[coin];
            if (!info || typeof info !== 'object') {
                return;
            }
            const card = findCoinCard(coinSummaries, coin);
            if (!card) {
                return;
            }
            const profitabilityEl = card.querySelector('.coin-profitability');
            const difficultyEl = card.querySelector('.coin-difficulty');
            if (!profitabilityEl || !difficultyEl) {
                return;
            }
            profitabilityEl.textContent = coinProfitabilityText(info.profitability);
            difficultyEl.textContent = coinDifficultyText(info.difficulty);
            profitabilityEl.classList.add('update-pulse');
            difficultyEl.classList.add('update-pulse');
            setTimeout(() => {
                profitabilityEl.classList.remove('update-pulse');
                difficultyEl.classList.remove('update-pulse');
            }, 1000);
        });
    }

    const coinSelect = document.getElementById('coin');
    if (coinSelect) {
        Array.from(coinSelect.options).forEach(option => {
            const info = coins[option.value];
            if (info && typeof info === 'object') {
                option.dataset.profitability = info.profitability;
            }
        });
    }
}

if (typeof document !== 'undefined') {
    document.addEventListener('DOMContentLoaded', function () {
        // Form validation for calculator
        const form = document.querySelector('form');
        if (form) {
            form.addEventListener('submit', function (e) {
                const hashRate = document.getElementById('hashRate');
                const powerCost = document.getElementById('powerCost');
                const powerUsage = document.getElementById('powerUsage');
                const hardwareCost = document.getElementById('hardwareCost');
            
                if (hashRate.value <= 0 || powerCost.value <= 0 || powerUsage.value <= 0 || hardwareCost.value <= 0) {
                    alert('Please enter positive values for all fields.');
                    e.preventDefault();
                }
            });
        }

        // Card hover animation
        const cards = document.querySelectorAll('.coin-card');
        cards.forEach(card => {
            card.addEventListener('mouseenter', function () {
                this.style.transform = 'translateY(-5px)';
            });
            card.addEventListener('mouseleave', function () {
                this.style.transform = 'translateY(0)';
            });
        });

        // The footer is position:fixed. Locking the list to the viewport
        // and hiding body overflow left every coin past the fold unreachable
        // when this script did not run, and hid the last row behind the footer.
        function reserveFooterSpace() {
            const footer = document.getElementById('site-footer');
            const mainContent = document.getElementById('main-content');
            if (!footer || !mainContent) {
                return;
            }
            const footerHeight = footer.offsetHeight;
            if (footerHeight <= 0) {
                return;
            }
            const space = footerHeight + 'px';
            mainContent.style.paddingBottom = space;
            document.documentElement.style.scrollPaddingBottom = space;
        }

        reserveFooterSpace();
        window.addEventListener('resize', reserveFooterSpace);

        // Real-time data polling
        function updateCoinData() {
            fetch('api/coins.php')
                .then(response => {
                    if (!response.ok) throw new Error('Network error');
                    return response.json();
                })
                .then(data => {
                    applyCoinPoll(data);
                })
                .catch(error => console.error('Error fetching coin data:', error));
        }

        // Poll every 60 seconds
        updateCoinData(); // Initial update
        setInterval(updateCoinData, 60000);
    
        const hardwareSelect = document.getElementById('hardware');
        if (hardwareSelect) {
            hardwareSelect.addEventListener('change', function () {
                const option = this.options[this.selectedIndex];
                const hashRate = option.getAttribute('data-hash-rate');
                const powerUsage = option.getAttribute('data-power-usage');
                if (hashRate) {
                    document.getElementById('hashRate').value = hashRate;
                }
                if (powerUsage) {
                    document.getElementById('powerUsage').value = powerUsage;
                }
            });
        }

        const coinSelector = document.getElementById('coin');
        if (coinSelector) {
            syncExplorerButton(coinSelector);
            coinSelector.addEventListener('change', function () {
                syncExplorerButton(this);
            });
        }
    });
}

if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        formatCoinNumber: formatCoinNumber,
        coinProfitabilityText: coinProfitabilityText,
        coinDifficultyText: coinDifficultyText,
        syncExplorerButton: syncExplorerButton
    };
}
