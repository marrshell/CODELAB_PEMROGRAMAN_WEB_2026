
const menuToggle = document.getElementById("menuToggle");
const navMenu = document.getElementById("navMenu");

if (menuToggle && navMenu) {
    menuToggle.addEventListener("click", () => {
        const menuAktif = navMenu.classList.toggle("active");

        menuToggle.textContent = menuAktif ? "✕" : "☰";
        menuToggle.setAttribute("aria-expanded", menuAktif);
    });

    navMenu.querySelectorAll("a").forEach((link) => {
        link.addEventListener("click", () => {
            navMenu.classList.remove("active");
            menuToggle.textContent = "☰";
            menuToggle.setAttribute("aria-expanded", "false");
        });
    });
}

const tourismGrid = document.getElementById("tourismGrid");
const loadingMessage = document.getElementById("loadingMessage");
const errorMessage = document.getElementById("errorMessage");
const searchInput = document.getElementById("searchInput");
const resultCount = document.getElementById("resultCount");
const emptyMessage = document.getElementById("emptyMessage");

let tourismData = [];

async function getTourismData() {
    loadingMessage.hidden = false;
    errorMessage.hidden = true;
    emptyMessage.hidden = true;
    resultCount.textContent = "";
    tourismGrid.replaceChildren();

    const apiURL =
        "https://id.wikipedia.org/w/api.php" +
        "?action=query" +
        "&generator=search" +
        "&gsrsearch=" + encodeURIComponent("wisata Bima") +
        "&gsrnamespace=0" +
        "&gsrlimit=20" +
        "&prop=pageimages%7Cextracts" +
        "&piprop=thumbnail" +
        "&pithumbsize=500" +
        "&exintro=1" +
        "&explaintext=1" +
        "&exsentences=3" +
        "&format=json" +
        "&origin=*";

    try {
        const response = await fetch(apiURL, {
            method: "GET"
        });

        if (!response.ok) {
            throw new Error("Gagal mengambil data dari server.");
        }

        const result = await response.json();

        tourismData = Object.values(result.query?.pages || {});

        if (tourismData.length === 0) {
            throw new Error("Data wisata tidak ditemukan dari API.");
        }

        displayTourism(tourismData);
    } catch (error) {
        errorMessage.textContent =
            "Gagal mengambil data wisata. Periksa koneksi internet " +
            "atau coba lagi beberapa saat.";
        errorMessage.hidden = false;
        console.error("Kesalahan Fetch API:", error);
    } finally {
        loadingMessage.hidden = true;
    }
}

function displayTourism(data) {
    tourismGrid.replaceChildren();

    resultCount.textContent =
        "Menampilkan " + data.length + " artikel.";

    emptyMessage.hidden = data.length !== 0;

    data.forEach((item) => {
        const card = document.createElement("article");
        card.className = "destination-card api-card";

        const content = document.createElement("div");
        content.className = "card-content";

        if (item.thumbnail?.source) {
            const image = document.createElement("img");
            image.src = item.thumbnail.source;
            image.alt = "Gambar artikel " + item.title;
            image.loading = "lazy";
            card.appendChild(image);
        }

        const title = document.createElement("h3");
        title.textContent = item.title;

        const description = document.createElement("p");
        description.textContent =
            item.extract || "Tidak ada ringkasan untuk artikel ini.";

        const link = document.createElement("a");
        link.className = "card-link";
        link.href = "https://id.wikipedia.org/?curid=" + item.pageid;
        link.target = "_blank";
        link.rel = "noopener noreferrer";
        link.textContent = "Baca selengkapnya ↗";

        content.append(title, description, link);
        card.appendChild(content);
        tourismGrid.appendChild(card);
    });
}

searchInput.addEventListener("input", () => {
    const keyword = searchInput.value.trim().toLowerCase();

    const filteredData = tourismData.filter((item) => {
        const title = (item.title || "").toLowerCase();
        const extract = (item.extract || "").toLowerCase();

        return title.includes(keyword) || extract.includes(keyword);
    });

    displayTourism(filteredData);
});

getTourismData();
