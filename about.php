<?php
include "includes/header.php";
?>

<h1>
  About </h1>
  <h2><img src="assets/images/logo.png" alt="Logo" style="height:40px; vertical-align:middle; margin-right:10px;">
   EchoBambooCraft
</h2><br><br>


<div class="card" style="padding:20px;">
  <p>
    EchoBambooCraft specializes in giving the best handmade designed products.
    You can buy the product and use it for home décor or gift it to someone special.
    You can also get customized products by filling the form in the
    <a href="customization.php">website</a>.
  </p>

  <p>
    EchoBambooCraft also provides training sessions — a 2-day demo or a full
    course lasting 1 to 3 months. You can grab the opportunity to learn these
    skills by registering through the form on our
    <a href="training.php">website</a>.
  </p>

  <p>
    Skilled workers can get employment opportunities and showcase their
    artistic talents through this <a href="employment.php">website</a>.
  </p>

  <h3>Gallery</h3>
  <div class="gallery-grid">
    <!-- Gallery Images -->
    <img src="assets/images/products/photo1.jpg" alt="Bamboo Craft Training">
    <img src="assets/images/products/photo2.jpg" alt="Bamboo Craft Workshop">
    <!-- Add more images if needed -->
  </div>

  <h3>Contact</h3>
  <p><strong>Artist:</strong> Gangamma</p>
  <p>Email: janhavi23gowda@gmail.com</p>
  <p>Contact No: 7676427261</p>
  <p>Address: Spring Mill Baity Chawl Compound, G.D. Ambekar Marg, Dadar Naigaon, Mumbai 400014</p>
</div>

<!-- Modal (Lightbox with Slideshow) -->
<div id="imageModal" class="modal">
  <span class="close" onclick="closeModal()">&times;</span>
  <span class="prev" onclick="changeSlide(-1)">&#10094;</span>
  <span class="next" onclick="changeSlide(1)">&#10095;</span>
  <img class="modal-content" id="modalImg">
  <div id="caption"></div>
</div>

<style>
  .gallery-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
    margin-top: 15px;
  }

  .gallery-grid img {
    width: 100%;
    height: 180px;
    object-fit: cover;
    border-radius: 8px;
    cursor: pointer;
    transition: transform 0.2s ease;
  }

  .gallery-grid img:hover {
    transform: scale(1.05);
  }

  /* Modal (fullscreen view) */
  .modal {
    display: none;
    position: fixed;
    z-index: 1000;
    padding-top: 60px;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    overflow: auto;
    background: rgba(0, 0, 0, 0.9);
    text-align: center;
  }

  .modal-content {
    max-width: 90%;
    max-height: 80vh;
    border-radius: 8px;
  }

  .close,
  .prev,
  .next {
    position: absolute;
    color: white;
    font-size: 40px;
    font-weight: bold;
    cursor: pointer;
    user-select: none;
  }

  .close {
    top: 20px;
    right: 35px;
  }

  .prev,
  .next {
    top: 50%;
    transform: translateY(-50%);
    padding: 10px;
  }

  .prev {
    left: 20px;
  }

  .next {
    right: 20px;
  }

  .close:hover,
  .prev:hover,
  .next:hover {
    color: #ccc;
  }

  #caption {
    margin-top: 10px;
    color: #ccc;
    font-size: 18px;
  }
</style>

<script>
  let currentIndex = 0;
  const images = document.querySelectorAll(".gallery-grid img");
  const modal = document.getElementById("imageModal");
  const modalImg = document.getElementById("modalImg");
  const captionText = document.getElementById("caption");

  // Open modal with clicked image
  images.forEach((img, index) => {
    img.addEventListener("click", () => {
      currentIndex = index;
      showSlide(currentIndex);
      modal.style.display = "block";
    });
  });

  // Show slide by index
  function showSlide(index) {
    if (index >= images.length) currentIndex = 0;
    if (index < 0) currentIndex = images.length - 1;
    modalImg.src = images[currentIndex].src;
    captionText.innerHTML = images[currentIndex].alt;
  }

  // Change slide (next/prev)
  function changeSlide(step) {
    currentIndex += step;
    showSlide(currentIndex);
  }

  // Close modal
  function closeModal() {
    modal.style.display = "none";
  }

  // Keyboard navigation
  document.addEventListener("keydown", function(event) {
    if (modal.style.display === "block") {
      if (event.key === "ArrowRight") changeSlide(1);
      if (event.key === "ArrowLeft") changeSlide(-1);
      if (event.key === "Escape") closeModal();
    }
  });
</script>

<?php
include "includes/footer.php";
?>
