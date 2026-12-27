// Same rule as App\Services\Billing\SubscriptionPrice. The amounts come from config/billing.php, through the page.
const money = (amount) => `${amount.toLocaleString('fr-FR')}\u00A0F\u00A0CFA`;

export default ({ student, minimum, setup }) => ({
    students: 300,
    get count() { return Math.min(Math.max(Math.floor(Number(this.students)) || 0, 0), 100000); },
    get isMinimum() { return this.count < minimum; },
    get yearly() { return Math.max(this.count, minimum) * student; },
    get firstYear() { return money(this.yearly + setup); },
    get nextYears() { return money(this.yearly); },
    // The remainder goes to the last part, like App\Support\Money::split.
    get instalments() {
        const share = Math.floor(this.yearly / 3);
        return [share + setup, share, this.yearly - 2 * share].map(money).join(', puis ');
    },
});
