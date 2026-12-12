document.addEventListener("DOMContentLoaded", function () {

  // 1. Pesan sukses (yang ditandai data-hilang) menghilang sendiri setelah 5 detik
  document.querySelectorAll(".alert[data-hilang]").forEach(function (el) {
    setTimeout(function () {
      el.classList.add("hilang");
      setTimeout(function () { el.remove(); }, 450);
    }, 5000);
  });


  document.querySelectorAll("form").forEach(function (form) {
    form.addEventListener("submit", function (e) {
      if (e.defaultPrevented) return;                       
      var tombol = form.querySelector("button:not([type=button])");
      if (!tombol) return;
      setTimeout(function () {                              
        tombol.querySelectorAll(".ripple").forEach(function (r) { r.remove(); });
        tombol.dataset.teks = tombol.innerHTML;
        tombol.disabled = true;
        tombol.innerHTML = '<span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Memproses...';
      }, 0);
    });
  });

  window.addEventListener("pageshow", function () {
    document.querySelectorAll("button[data-teks]").forEach(function (t) {
      t.disabled = false;
      t.innerHTML = t.dataset.teks;
    });
  });


  document.querySelectorAll("input[type=password]").forEach(function (input) {
    var grup = document.createElement("div");
    grup.className = "input-group";
    input.parentNode.insertBefore(grup, input);
    grup.appendChild(input);

    var btn = document.createElement("button");
    btn.type = "button";
    btn.className = "btn btn-outline-secondary";
    btn.textContent = "Lihat";
    btn.addEventListener("click", function () {
      var tampil = input.type === "password";
      input.type = tampil ? "text" : "password";
      btn.textContent = tampil ? "Sembunyi" : "Lihat";
    });
    grup.appendChild(btn);
  });


  var file = document.querySelector("input[type=file][name=gambar]");
  if (file) {
    var img = document.createElement("img");
    img.className = "preview-gambar";
    img.alt = "";
    img.hidden = true;
    file.insertAdjacentElement("afterend", img);
    file.addEventListener("change", function () {
      var f = file.files[0];
      if (f && f.type.indexOf("image/") === 0) {
        img.src = URL.createObjectURL(f);
        img.hidden = false;
      } else {
        img.hidden = true;
      }
    });
  }


  var pertama = document.querySelector(".auth-box input");
  if (pertama) pertama.focus();

  var kurangiGerak = window.matchMedia("(prefers-reduced-motion: reduce)").matches;


  if (!kurangiGerak) {
    document.addEventListener("click", function (e) {
      var tombol = e.target.closest(".btn");
      if (!tombol || tombol.disabled || tombol.classList.contains("btn-link")) return;
      var kotak = tombol.getBoundingClientRect();
      var d = Math.max(kotak.width, kotak.height);
      var x = e.detail === 0 ? kotak.width / 2 : e.clientX - kotak.left;    // klik lewat keyboard: dari tengah
      var y = e.detail === 0 ? kotak.height / 2 : e.clientY - kotak.top;
      var r = document.createElement("span");
      r.className = "ripple";
      r.style.width = r.style.height = d + "px";
      r.style.left = (x - d / 2) + "px";
      r.style.top = (y - d / 2) + "px";
      tombol.appendChild(r);
      setTimeout(function () { r.remove(); }, 600);
    });
  }


  document.querySelectorAll(".card.h-100").forEach(function (kartu) {
    kartu.addEventListener("mousemove", function (e) {
      var k = kartu.getBoundingClientRect();
      kartu.style.setProperty("--mx", (e.clientX - k.left) + "px");
      kartu.style.setProperty("--my", (e.clientY - k.top) + "px");
    });
  });
});
