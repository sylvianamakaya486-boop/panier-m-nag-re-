<?php
// footer.php - Version bleu/blanc
?>
<!-- JavaScript Bootstrap -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    // Animation smooth scroll
    $(document).ready(function() {
        $('a[href^="#"]').on('click', function(e) {
            e.preventDefault();
            var target = $(this.getAttribute('href'));
            if (target.length) {
                $('html, body').stop().animate({
                    scrollTop: target.offset().top - 70
                }, 1000);
            }
        });
        
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            $('.alert').fadeOut('slow');
        }, 5000);
    });
</script>

<footer>
    <div class="container">
        <div class="row">
            <div class="col-md-4 mb-4">
                <h5><i class="fas fa-shopping-basket"></i> Panier Ménagère</h5>
                <p class="mt-3">Votre partenaire courses en ligne avec livraison à domicile. Des produits frais, des prix abordables, un service fiable.</p>
                <div class="social-icons">
                    <a href="#"><i class="fab fa-facebook-f"></i></a>
                    <a href="#"><i class="fab fa-whatsapp"></i></a>
                    <a href="#"><i class="fab fa-instagram"></i></a>
                    <a href="#"><i class="fab fa-twitter"></i></a>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <h5>Liens rapides</h5>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="index.php"><i class="fas fa-chevron-right me-2"></i>Accueil</a></li>
                    <li class="mb-2"><a href="client/catalogue.php"><i class="fas fa-chevron-right me-2"></i>Catalogue</a></li>
                    <li class="mb-2"><a href="cgu.php"><i class="fas fa-chevron-right me-2"></i>Conditions générales</a></li>
                    <li class="mb-2"><a href="#"><i class="fas fa-chevron-right me-2"></i>Contact</a></li>
                </ul>
            </div>
            <div class="col-md-4 mb-4">
                <h5>Contact</h5>
                <ul class="list-unstyled">
                    <li class="mb-2"><i class="fas fa-phone me-2"></i> +242 06 410 65 21 / 05 646 51 36</li>
                    <li class="mb-2"><i class="fas fa-envelope me-2"></i> sylvianamakaya486@gmail.com</li>
                    <li class="mb-2"><i class="fas fa-map-marker-alt me-2"></i> République du Congo, Pointe-Noire</li>
                </ul>
            </div>
        </div>
        <div class="copyright">
            <p>&copy; 2026 Panier de la Ménagère - Emma + | Tous droits réservés</p>
            <p class="small">KENGUE PEMBA Rodilène Sylviana - Etudiante en génie informatique licence 2</p>
        </div>
    </div>
</footer>
</body>
</html>