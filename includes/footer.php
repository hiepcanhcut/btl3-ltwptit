    </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.2/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.alert-dark').forEach(el=>{setTimeout(()=>{el.style.transition='opacity .5s';el.style.opacity='0';setTimeout(()=>el.remove(),500)},5000)});
document.querySelectorAll('[data-confirm]').forEach(btn=>{btn.addEventListener('click',e=>{if(!confirm(btn.dataset.confirm||'Bạn có chắc chắn?'))e.preventDefault()})});
const sa=document.getElementById('select-all');
if(sa){sa.addEventListener('change',function(){document.querySelectorAll('.row-check').forEach(cb=>cb.checked=this.checked)})}
</script>
<script>
document.addEventListener('DOMContentLoaded',function(){document.querySelectorAll('.fade-in, .slide-in, .bounce-in').forEach((e,t)=>{e.style.animationDelay=`${t*.1}s`})});
</script>
</body></html>
