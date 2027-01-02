document.querySelector('aside input[type=search]')?.addEventListener('input',function(){
  const term=this.value.trim().toLowerCase();
  for(const link of this.parentNode.querySelectorAll('a')) link.hidden=!link.textContent.toLowerCase().includes(term);
});
document.querySelector('[name=test_booking]')?.addEventListener('click',event=>{
  if(!confirm('Create a marked test record and assign it to the next active planner? No customer email will be sent.')) event.preventDefault();
});
