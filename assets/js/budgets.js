(() => {
  const type = document.getElementById('budget-type');
  const field = document.getElementById('budget-category-field');
  const category = document.getElementById('budget-category');
  if (!type || !field || !category) return;
  const update = () => {
    const needsCategory = type.value === 'category';
    field.hidden = !needsCategory;
    category.required = needsCategory;
  };
  type.addEventListener('change', update);
  update();
})();
