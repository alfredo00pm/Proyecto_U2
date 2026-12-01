  <div id="accesibilidad" class="container my-4">
    <div class="footer-accesibilidad">
      <p class="mb-2">Accesibilidad Visual • Cambia entre Modo Oscuro y Modo Claro</p>
      <input type="checkbox" id="modo-luz" class="theme-checkbox" aria-label="Cambiar modo de luz">
      <label for="modo-luz" class="theme-toggle-btn">
        <span class="texto-cuando-oscuro">☀️ Activar Modo Claro (Luz)</span>
        <span class="texto-cuando-claro">🌙 Volver a Modo Oscuro</span>
      </label>
    </div>
  </div>

  <footer id="contacto" class="pie-pagina">
    <div class="container">
      <div class="row g-4 pb-4">
        <div class="col-md-4 footer-col">
          <h3>RITMO</h3>
          <p>Proyecto escolar de recomendaciones musicales con PHP, MySQL (PDO), sesiones por rol, subida de archivos y Summernote.</p>
        </div>

        <div class="col-md-4 footer-col">
          <h3>Explora</h3>
          <ul>
            <li><a href="index.php#top">Inicio</a></li>
            <li><a href="index.php#canciones">Canciones destacadas</a></li>
            <li><a href="index.php#comunidad">Comunidad</a></li>
            <li><a href="crear.php">Recomendar canción</a></li>
            <li><a href="modelo_er.png" target="_blank">Modelo E-R</a></li>
          </ul>
        </div>

        <div class="col-md-4 footer-col">
          <h3>Contacto</h3>
          <p>contacto@ritmo-musica.com</p>
          <p class="texto-chico">Materia de Desarrollo Web · 2026</p>
        </div>
      </div>

      <div class="footer-abajo">
        <p class="mb-0">© 2026 RITMO · Proyecto universitario.</p>
        <a href="#top">Volver arriba ↑</a>
      </div>
    </div>
  </footer>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-bs5.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/lang/summernote-es-ES.min.js"></script>
  <script src="js/app.js"></script>
</body>
</html>
