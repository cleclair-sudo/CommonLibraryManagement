const searchArea = document.querySelector('#search-area');
const searchInput = document.querySelector('#guide-search');
const searchResults = document.querySelector('#search-results');
const sections = Array.from(document.querySelectorAll('.guide-section'));

searchArea.hidden = false;

searchInput.addEventListener('input', () => {
  const query = searchInput.value.trim().toLowerCase();
  searchResults.replaceChildren();

  if (!query) {
    return;
  }

  const terms = query.split(/\s+/);
  const matches = sections.filter((section) => {
    const text = section.textContent.toLowerCase();
    return terms.every((term) => text.includes(term));
  });
  const message = document.createElement('p');
  message.textContent = matches.length
    ? `${matches.length} ${matches.length === 1 ? 'section' : 'sections'} found`
    : 'No sections found. Try another search or use your browser’s find feature.';
  searchResults.append(message);

  if (!matches.length) {
    return;
  }

  const list = document.createElement('ul');
  matches.forEach((section) => {
    const item = document.createElement('li');
    const link = document.createElement('a');
    link.href = `#${section.id}`;
    link.textContent = section.querySelector('h2').textContent;
    item.append(link);
    list.append(item);
  });
  searchResults.append(list);
});
