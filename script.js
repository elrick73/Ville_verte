const gridContainer = document.getElementById("grid_container");

const btnConstruire = document.getElementById("Construire");
const menuChoix = document.getElementById("menu-choix");

const btnPark = document.getElementById("park");
const btnMaison = document.getElementById("maison");
const btnEolienne = document.getElementById("eolienne");
const btnCommerce = document.getElementById("commerce");
const btnEau = document.getElementById("eau");
const btnDemolir = document.getElementById("demolir");

const valElec = document.getElementById("val-elec");
const valMaisonsTotal = document.getElementById("val-maisons-total");
const valEau = document.getElementById("val-eau");
const valCommerces = document.getElementById("val-commerces");

const taille = Math.max(5, parseInt(gridContainer?.dataset.taille || "10", 10));
let batimentEnCours = null;

const COUTS = {
    park: { code: "P", prix: 60, icone: "🌱", classe: "case-park" },
    maison: { code: "M", prix: 100, icone: "🏠", classe: "case-maison" },
    eolienne: { code: "Eo", prix: 200, icone: "⚡", classe: "case-eolienne" },
    commerce: { code: "C", prix: 250, icone: "🏬", classe: "case-commerce" },
    eau: { code: "Ea", prix: 180, icone: "💧", classe: "case-eau" }
};

const TOUTES_LES_CLASSES = ["case-park", "case-maison", "case-eolienne", "case-commerce", "case-eau"];

function mettreAJourStatsGrille() {
    const cases = gridContainer.querySelectorAll(".case");
    let maisons = 0;
    let eoliennes = 0;
    let eaux = 0;
    let commerces = 0;

    cases.forEach((cell) => {
        if (cell.classList.contains("case-maison")) maisons++;
        if (cell.classList.contains("case-eolienne")) eoliennes++;
        if (cell.classList.contains("case-eau")) eaux++;
        if (cell.classList.contains("case-commerce")) commerces++;
    });

    if (valMaisonsTotal) valMaisonsTotal.textContent = String(maisons);
    if (valElec) valElec.textContent = String(Math.min(maisons, eoliennes * 2));
    if (valEau) valEau.textContent = String(Math.min(maisons, eaux * 2));
    if (valCommerces) valCommerces.textContent = String(commerces);
}

// CHANGEMENT : au lieu de modifier seulement l'écran, on envoie l'action à PHP qui l'enregistre
function envoyerAction(action, maCase, code) {
    const form = document.getElementById("form-batiment");
    form.elements["action"].value = action;
    form.elements["x"].value = maCase.dataset.colonne;
    form.elements["y"].value = maCase.dataset.ligne;
    form.elements["code"].value = code;
    form.submit();
}

function chargerBatimentsDepuisServeur() {
    if (!gridContainer?.dataset.batiments) return;

    try {
        const places = JSON.parse(gridContainer.dataset.batiments);
        if (!Array.isArray(places)) return;

        places.forEach((b) => {
            const x = Number(b.x ?? b.colonne);
            const y = Number(b.y ?? b.ligne);
            const code = String(b.code ?? b.type ?? "");
            const type = Object.keys(COUTS).find((t) => COUTS[t].code === code); // CHANGEMENT
            const config = COUTS[type];
            if (!config || Number.isNaN(x) || Number.isNaN(y)) return;

            const cible = gridContainer.querySelector(`.case[data-ligne="${y}"][data-colonne="${x}"]`);
            if (cible) {
                cible.textContent = config.icone;
                cible.classList.remove(...TOUTES_LES_CLASSES);
                cible.classList.add(config.classe);
                cible.dataset.type = type;
            }
        });
    } catch (e) {
        console.warn("Impossible de lire data-batiments :", e);
    }
}

function initialiserGrille() {
    if (!gridContainer) return;

    gridContainer.innerHTML = "";
    gridContainer.style.display = "grid";
    gridContainer.style.gridTemplateColumns = `repeat(${taille}, 1fr)`;

    const totalCases = taille * taille;

    for (let i = 0; i < totalCases; i++) {
        const maCase = document.createElement("div");
        maCase.classList.add("case");
        maCase.dataset.ligne = String(Math.floor(i / taille));
        maCase.dataset.colonne = String(i % taille);

        maCase.addEventListener("click", () => {
            if (!batimentEnCours) return;

            if (batimentEnCours === "demolir") {
                envoyerAction("demolir", maCase, "");
            } else if (!maCase.dataset.type) {
                envoyerAction("construire", maCase, COUTS[batimentEnCours].code);
            }
        });

        gridContainer.appendChild(maCase);
    }

    chargerBatimentsDepuisServeur();
    mettreAJourStatsGrille();
}

if (btnConstruire && menuChoix) {
    btnConstruire.addEventListener("click", () => {
        menuChoix.classList.toggle("actif");
    });
}

btnPark?.addEventListener("click", () => { batimentEnCours = "park"; });
btnMaison?.addEventListener("click", () => { batimentEnCours = "maison"; });
btnEolienne?.addEventListener("click", () => { batimentEnCours = "eolienne"; });
btnCommerce?.addEventListener("click", () => { batimentEnCours = "commerce"; });
btnEau?.addEventListener("click", () => { batimentEnCours = "eau"; });
btnDemolir?.addEventListener("click", () => { batimentEnCours = "demolir"; });

initialiserGrille();