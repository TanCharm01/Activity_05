const wrapper = document.querySelector('.auth-wrapper');
const switchButtons = document.querySelectorAll('.switch-btn');

switchButtons.forEach(button => {
  button.addEventListener('click', () => {
    console.log("Button clicked:", button.getAttribute('data-target'));
    const target = button.getAttribute('data-target');

    if (target === 'register') {
      wrapper.classList.add('show-register');
    } else {
      wrapper.classList.remove('show-register');
    }
  });
});
