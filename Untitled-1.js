// Membuat variabel untuk menyimpan data form sementara
let formData = {};

// Mendapatkan semua input, select, dan file pada form
const formElements = document.querySelectorAll('input, select, textarea');

// Menyimpan data form pada variabel formData ketika terjadi perubahan pada salah satu input, select, atau file
formElements.forEach(element => {
  element.addEventListener('change', () => {
    if (element.type === 'file') {
      // Jika element merupakan tipe file, hanya menyimpan nama file sementara
      formData[element.name] = element.files[0] ? element.files[0].name : null;
    } else if (element.type === 'checkbox') {
      // Jika element merupakan tipe checkbox, menyimpan status checked atau tidak
      formData[element.name] = element.checked;
    } else {
      // Untuk input dan select, menyimpan value
      formData[element.name] = element.value;
    }
    localStorage.setItem('formData', JSON.stringify(formData));
  });
});

// Mengisi data form kembali ketika page di reload
window.onload = () => {
  const savedFormData = localStorage.getItem('formData');
  if (savedFormData) {
    formData = JSON.parse(savedFormData);
    Object.keys(formData).forEach(name => {
      const element = document.querySelector(`[name="${name}"]`);
      if (element) {
        if (element.type === 'file') {
          // Jika element merupakan tipe file, menampilkan nama file
          const fileName = formData[name];
          if (fileName) {
            const fileLabel = element.parentNode.querySelector('label');
            if (fileLabel) {
              fileLabel.textContent = fileName;
            }
          }
        } else if (element.type === 'checkbox') {
          // Jika element merupakan tipe checkbox, menandai sebagai checked atau tidak
          element.checked = formData[name];
        } else {
          // Untuk input dan select, mengisi value
          element.value = formData[name];
        }
      }
    });
  }
};
