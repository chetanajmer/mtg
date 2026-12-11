{{-- Checks a category picture's size as soon as it is chosen (the server checks again on save):
     inputs with data-size="WIDTHxHEIGHT" must be exactly that size, else the file is cleared and a message shown. --}}
<script>
(function () {
  function check(input) {
    var box = input.parentNode;
    var old = box.querySelector('.cat-size-error');
    if (old) old.remove();
    var file = input.files && input.files[0];
    if (!file) return;
    var want = input.dataset.size.split('x').map(Number);
    var show = function (msg) {
      var p = document.createElement('p');
      p.className = 'text-danger cat-size-error';
      p.style.marginTop = '6px';
      p.textContent = msg;
      input.insertAdjacentElement('afterend', p);
      input.value = '';
    };
    if (!/^image\/(jpeg|png|webp)$/.test(file.type)) {
      show(input.dataset.label + ' must be JPG, PNG or WEBP.');
      return;
    }
    var img = new Image();
    img.onload = function () {
      if (img.naturalWidth !== want[0] || img.naturalHeight !== want[1]) {
        show(input.dataset.label + ' must be exactly ' + want[0] + ' x ' + want[1] + ' px. This picture is ' + img.naturalWidth + ' x ' + img.naturalHeight + ' px.');
      }
      URL.revokeObjectURL(img.src);
    };
    img.onerror = function () { show(input.dataset.label + ' could not be read as a picture.'); };
    img.src = URL.createObjectURL(file);
  }
  document.querySelectorAll('input[type=file][data-size]').forEach(function (input) {
    input.addEventListener('change', function () { check(input); });
  });
})();
</script>
