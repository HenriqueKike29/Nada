const reg1 = document.getElementById("reg1")
const reg2 = document.getElementById("reg2")
const reg3 = document.getElementById("reg3")
const curativos_s = document.getElementById("curativos_selecionados")
const infantarios_s = document.getElementById("infantarios_selecionados")
const salvamentos_s = document.getElementById("salvamentos_selecionados")

reg1.addEventListener("click",function(){
    curativos_s.style.display = "block"
    infantarios_s.style.display = "none"
    salvamentos_s.style.display = "none"
})
reg2.addEventListener("click",function(){
    curativos_s.style.display = "none"
    infantarios_s.style.display = "block"
    salvamentos_s.style.display = "none"
})
reg3.addEventListener("click",function(){
    curativos_s.style.display = "none"
    infantarios_s.style.display = "none"
    salvamentos_s.style.display = "block"
})
