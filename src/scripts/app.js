import { load } from "piecesjs";

// Invoker commands open and close the drawer and the modal: Safari 26.2, Firefox 144, Chrome 139 for request-close.
async function loadInvokers() {
	if (!("command" in HTMLButtonElement.prototype)) {
		await import("invokers-polyfill");
	}
}

load("cinq-drawer", async () => {
	await loadInvokers();
	await import("@agencecinq/drawer");
});
load("cinq-modal", async () => {
	await loadInvokers();
	await import("@agencecinq/modal");
});
load("cinq-accordion", () => import("@agencecinq/accordion"));
load("cinq-disclosure-button", () => import("@agencecinq/disclosure-button"));
load("cinq-disclosure-navigation", () => import("@agencecinq/disclosure-navigation"));
load("cinq-switch", () => import("@agencecinq/switch"));
load("cinq-windowsplitter", () => import("@agencecinq/windowsplitter"));
load("cinq-grid", () => import("./components/Grid.ts"));
load("cinq-snake", async () => {
	await import("@agencecinq/snake");
	await import("./components/Snake.ts");
});
load("cinq-toast", async () => {
	await import("@agencecinq/toast");
	await import("./components/FormToast.ts");
});
load("cinq-consent", () => import("./components/Consent.ts"));
load("cinq-configurator", () => import("./components/Configurator.ts"));
load("cinq-scheme", () => import("./components/Scheme.ts"));
