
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

const contactForm = document.getElementById("contactForm");

if (contactForm) {
    contactForm.addEventListener("submit", (event) => {
        event.preventDefault();

        const nama = document.getElementById("nama").value.trim();
        const email = document.getElementById("email").value.trim();
        const pesan = document.getElementById("pesan").value.trim();
        const formMessage = document.getElementById("formMessage");

        formMessage.className = "form-message";

        if (!nama || !email || !pesan) {
            formMessage.textContent = "Semua kolom wajib diisi.";
            formMessage.classList.add("error");
            return;
        }

        const polaEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if (!polaEmail.test(email)) {
            formMessage.textContent = "Format email belum benar.";
            formMessage.classList.add("error");
            return;
        }

        formMessage.textContent =
            "Terima kasih! Formulir berhasil divalidasi.";
        formMessage.classList.add("success");

        contactForm.reset();
    });
}