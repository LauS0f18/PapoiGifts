// Administrar grupo: muestra el panel de la pestaña seleccionada y oculta los demás.
document.addEventListener("DOMContentLoaded", () => {
  const tabs = document.querySelectorAll(".tab");
  const paneles = document.querySelectorAll(".tab-panel");

  tabs.forEach((tab) => {
    tab.addEventListener("click", () => {
      tabs.forEach((t) => {
        const activa = t === tab;
        t.classList.toggle("active", activa);
        t.setAttribute("aria-selected", String(activa));
      });
      // Si la URL trae #panel-..., abre esa pestaña (por ejemplo, tras reenviar desde "Sorteo activo").
      if (location.hash) {
        const destino = document.querySelector(
          `.tab[data-panel="${location.hash.slice(1)}"]`,
        );
        if (destino) destino.click();
      }
      paneles.forEach((p) => {
        p.hidden = p.id !== tab.dataset.panel;
      });
    });
  });
});

// Modales del grupo (editar / eliminar):
document.addEventListener("DOMContentLoaded", () => {
  const cerrarTodos = () =>
    document
      .querySelectorAll("[data-modal].is-open")
      .forEach((m) => m.classList.remove("is-open"));

  document.querySelectorAll("[data-abrir-modal]").forEach((btn) => {
    btn.addEventListener("click", () => {
      const modal = document.getElementById(btn.dataset.abrirModal);
      if (!modal) return;
      modal.classList.add("is-open");
      const campo = modal.querySelector('input[type="text"]');
      if (campo) {
        campo.focus();
        campo.select();
      }
    });
  });
  document.querySelectorAll("[data-modal]").forEach((modal) => {
    modal.addEventListener("click", (e) => {
      if (e.target === modal) cerrarTodos();
    });
    modal
      .querySelectorAll("[data-cerrar-modal]")
      .forEach((b) => b.addEventListener("click", cerrarTodos));
  });
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") cerrarTodos();
  });
});
