"use strict";
const botonMenu = document.querySelector("#menu-toggle");
const menuMovil = document.querySelector("#mobile-menu");

if (botonMenu && menuMovil) {
  const mostrarMenu = (abierto) => {
    menuMovil.hidden = !abierto;
    botonMenu.setAttribute("aria-expanded", String(abierto));
    botonMenu.textContent = abierto ? "Cerrar" : "Menú";
  };

  botonMenu.addEventListener("click", () => {
    mostrarMenu(menuMovil.hidden);
  });

  // Escape cierra el menú y devuelve el foco al botón que lo abrió.
  document.addEventListener("keydown", (evento) => {
    if (evento.key === "Escape" && !menuMovil.hidden) {
      mostrarMenu(false);
      botonMenu.focus();
    }
  });
}
