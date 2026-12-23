(function () {
  document.querySelectorAll('.role-choice input').forEach(function (radio) {
    radio.addEventListener('change', function () {
      var fields = document.querySelector('.provider-fields');
      if (fields) fields.hidden = this.value !== 'provider';
    });
  });
})();
