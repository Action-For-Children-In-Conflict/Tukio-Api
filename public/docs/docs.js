document.addEventListener('DOMContentLoaded', () => {
  // Mobile sidebar toggle
  const toggleBtn = document.getElementById('mobileToggle');
  const sidebar = document.getElementById('sidebar');
  if (toggleBtn && sidebar) {
    toggleBtn.addEventListener('click', () => {
      sidebar.classList.toggle('open');
    });
  }

  // Copy buttons
  document.querySelectorAll('.copy-btn').forEach(button => {
    button.addEventListener('click', () => {
      const targetId = button.getAttribute('data-target');
      const targetElem = document.getElementById(targetId);
      if (!targetElem) return;

      const text = targetElem.innerText || targetElem.textContent;
      navigator.clipboard.writeText(text).then(() => {
        const originalText = button.innerHTML;
        button.innerHTML = '✓ Copied!';
        setTimeout(() => {
          button.innerHTML = originalText;
        }, 2000);
      });
    });
  });

  // Tab switching
  document.querySelectorAll('.tabs').forEach(tabContainer => {
    const buttons = tabContainer.querySelectorAll('.tab-btn');
    buttons.forEach(btn => {
      btn.addEventListener('click', () => {
        const target = btn.getAttribute('data-tab');
        const parentPanel = tabContainer.closest('.code-panel');
        if (!parentPanel) return;

        buttons.forEach(b => b.classList.remove('active'));
        btn.classList.add('active');

        parentPanel.querySelectorAll('.tab-content').forEach(content => {
          if (content.getAttribute('data-tab') === target) {
            content.style.display = 'block';
          } else {
            content.style.display = 'none';
          }
        });
      });
    });
  });

  // Search filter
  const searchInput = document.getElementById('apiSearch');
  if (searchInput) {
    searchInput.addEventListener('input', (e) => {
      const query = e.target.value.toLowerCase().trim();
      const cards = document.querySelectorAll('.endpoint-card');
      const navItems = document.querySelectorAll('.nav-item');

      cards.forEach(card => {
        const text = card.innerText.toLowerCase();
        if (text.includes(query)) {
          card.style.display = 'block';
        } else {
          card.style.display = 'none';
        }
      });

      navItems.forEach(item => {
        const text = item.innerText.toLowerCase();
        if (text.includes(query) || !query) {
          item.style.display = 'flex';
        } else {
          item.style.display = 'none';
        }
      });
    });
  }

  // Active section scroll spy
  const sections = document.querySelectorAll('.doc-section, .endpoint-card');
  const navLinks = document.querySelectorAll('.nav-item');

  window.addEventListener('scroll', () => {
    let currentId = '';
    const scrollPos = window.scrollY + 120;

    sections.forEach(section => {
      if (section.id && section.offsetTop <= scrollPos) {
        currentId = section.id;
      }
    });

    if (currentId) {
      navLinks.forEach(link => {
        if (link.getAttribute('href') === `#${currentId}`) {
          link.classList.add('active');
        } else {
          link.classList.remove('active');
        }
      });
    }
  });
});
